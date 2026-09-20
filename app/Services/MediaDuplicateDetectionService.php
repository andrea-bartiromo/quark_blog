<?php

namespace App\Services;

use App\Models\Media;
use App\Services\Concerns\ResolvesMediaFileSafely;
use Illuminate\Support\Facades\Log;

/**
 * Cantiere 96 (programma "100 cantieri Kairus"). Ispezione diretta: nessun
 * servizio/comando esistente calcola un hash di contenuto per i file della
 * Libreria media — MediaWebpAuditService rileva "file mancante"/formato non
 * ottimale, MediaLibraryHealthAudit aggiunge testo alternativo/credito/peso,
 * ma nessuno dei due individua due record Media distinti che puntano a file
 * BYTE-PER-BYTE identici (stesso contenuto caricato due volte con nomi
 * diversi, es. dopo un doppio import).
 *
 * Sola lettura per costruzione: nessun file viene mai cancellato o
 * modificato qui — il cantiere lo richiede esplicitamente ("no
 * auto-delete"). Un gruppo di duplicati è solo un dato per l'editor, che
 * decide se/quale copia rimuovere manualmente dall'interfaccia di
 * gestione media già esistente.
 *
 * Stessa root di lettura di MediaWebpAuditService (public_path('assets/img'),
 * la root della release Laravel) — non MediaServedRoot, che è la root
 * pubblicamente servita usata solo per verificare la presenza in
 * MediaLibraryHealthAudit: qui serve leggere i byte reali del file per
 * calcolarne l'hash, non solo verificarne l'esistenza.
 */
class MediaDuplicateDetectionService
{
    use ResolvesMediaFileSafely;

    /**
     * @return array{
     *     analyzed: int,
     *     duplicate_groups: list<array{hash: string, file_count: int, total_size: int, wasted_bytes: int, files: list<array{id: int, filename: string, disk_name: string, size: int}>}>,
     *     duplicate_file_count: int,
     *     wasted_bytes: int,
     *     unreadable_count: int
     * }
     */
    public function detect(): array
    {
        $root = public_path('assets/img');

        $byHash = [];
        $analyzed = 0;
        $unreadable = 0;

        foreach (Media::query()->get() as $media) {
            $analyzed++;

            try {
                $path = $this->safeExistingFilePath($root, $media->disk_name);
            } catch (\RuntimeException $exception) {
                $unreadable++;
                Log::info('MediaDuplicateDetectionService: file non risolvibile, escluso dal confronto duplicati.', [
                    'media_id' => $media->id,
                    'disk_name' => $media->disk_name,
                    'reason' => $exception->getMessage(),
                ]);

                continue;
            }

            // @: stesso pattern già in uso altrove nel dominio media
            // (MediaWebpAuditService, PublicMediaSyncService, ImageService)
            // — un file non leggibile (permessi, rimosso tra la risoluzione
            // del path e questa riga) emette un warning PHP che
            // l'error handler di Laravel converte in ErrorException non
            // gestita: senza @ l'intero audit si interromperebbe invece di
            // contare il file come non leggibile e proseguire (Codex P2).
            $hash = @hash_file('sha256', $path);

            if ($hash === false) {
                $unreadable++;

                continue;
            }

            $byHash[$hash][] = [
                'id' => $media->id,
                'filename' => $media->filename,
                'disk_name' => $media->disk_name,
                'size' => $media->size,
            ];
        }

        $duplicateGroups = [];
        $duplicateFileCount = 0;
        $wastedBytes = 0;

        foreach ($byHash as $hash => $files) {
            if (count($files) < 2) {
                continue;
            }

            $totalSize = array_sum(array_column($files, 'size'));

            // "Spreco" = copie oltre la prima: se 3 file identici da 100KB
            // ciascuno, 200KB sono recuperabili tenendone solo uno.
            $groupWasted = $totalSize - $files[0]['size'];

            $duplicateGroups[] = [
                'hash' => $hash,
                'file_count' => count($files),
                'total_size' => $totalSize,
                'wasted_bytes' => $groupWasted,
                'files' => $files,
            ];

            $duplicateFileCount += count($files);
            $wastedBytes += $groupWasted;
        }

        usort($duplicateGroups, fn (array $a, array $b) => $b['wasted_bytes'] <=> $a['wasted_bytes']);

        return [
            'analyzed' => $analyzed,
            'duplicate_groups' => $duplicateGroups,
            'duplicate_file_count' => $duplicateFileCount,
            'wasted_bytes' => $wastedBytes,
            'unreadable_count' => $unreadable,
        ];
    }
}
