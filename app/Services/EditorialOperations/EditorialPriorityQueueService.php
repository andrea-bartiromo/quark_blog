<?php

namespace App\Services\EditorialOperations;

use App\Models\ArticleMaintenanceTask;
use App\Models\InternalIssueReport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cantiere 90 (programma "100 cantieri Kairus"): "Coda priorità
 * modificabile dall'editor".
 *
 * La coda di manutenzione editoriale (Cantiere 77, ArticleMaintenanceTask)
 * e l'inbox interna (Cantiere 88, InternalIssueReport) hanno già ciascuna
 * una priorità low/medium/high — ma sono due code separate: nulla
 * permetteva a un editor di dire "questa segnalazione dell'inbox va
 * lavorata PRIMA di quel candidato di manutenzione", perché le due scale
 * di priorità vivono in domini diversi e non sono mai state confrontate
 * l'una con l'altra in un'unica lista ordinabile.
 *
 * Questo servizio unisce i due elenchi (soli elementi ancora aperti:
 * ArticleMaintenanceTask::pending(), InternalIssueReport::openOrInProgress())
 * in un'unica coda, ordinata per queue_rank quando presente — un numero
 * condiviso tra i due domini, assegnato per la prima volta solo quando
 * l'editor sposta esplicitamente una riga (stesso principio "lazy" già
 * usato da EditorialMaintenanceQueueService::syncNewCandidates(): mai una
 * scrittura finché non serve davvero). Finché nessuno interviene, l'ordine
 * naturale è priorità (alta prima) poi data di creazione (più vecchio
 * prima) — mai un ordine arbitrario o casuale.
 *
 * Sola lettura per queue(): nessuna scrittura implicita. moveUp()/
 * moveDown() sono le uniche scritture, entrambe dentro una transazione che
 * blocca con lockForUpdate() OGNI riga di entrambi i domini prima di
 * leggerla (lockedQueue()) — non solo le due righe coinvolte nello
 * scambio, perché lo spostamento materializza un rank su TUTTE le righe
 * attualmente in coda: due editor in concorrenza che leggessero lo stesso
 * snapshot non ancora rankato potrebbero altrimenti sovrascriversi a
 * vicenda (Codex #651, P1). Stessa corsa di scrittura concorrente già
 * affrontata nei Cantieri 85/87/88, qui estesa a un intero insieme di
 * righe invece che a una singola.
 */
class EditorialPriorityQueueService
{
    public const TYPE_MAINTENANCE = 'maintenance';

    public const TYPE_INBOX = 'inbox';

    private const PRIORITY_SORT_WEIGHT = [
        'high' => 0,
        'medium' => 1,
        'low' => 2,
    ];

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function queue(): Collection
    {
        return $this->buildQueue(lock: false);
    }

    /**
     * Stessa lista di queue(), ma con lockForUpdate() sulle righe di
     * entrambi i domini PRIMA di leggerle (Codex #651, P1, verificato
     * reale): senza, due editor che riordinano in concorrenza potevano
     * entrambi leggere lo stesso snapshot non ancora rankato, materializzare
     * ciascuno il proprio ordine 1..N e l'ultimo a scrivere cancellava
     * silenziosamente lo spostamento dell'altro. Usata solo dentro
     * swapWithNeighbor(), mai per il rendering della pagina (dove un
     * lockForUpdate() fuori da una transazione di scrittura non avrebbe
     * senso).
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function lockedQueue(): Collection
    {
        return $this->buildQueue(lock: true);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function buildQueue(bool $lock): Collection
    {
        $maintenanceQuery = ArticleMaintenanceTask::query()->pending()->with('article:id,title,slug');
        $inboxQuery = InternalIssueReport::query()->openOrInProgress();

        if ($lock) {
            $maintenanceQuery->lockForUpdate();
            $inboxQuery->lockForUpdate();
        }

        $maintenance = $maintenanceQuery->get()
            ->map(fn (ArticleMaintenanceTask $task) => $this->row(
                self::TYPE_MAINTENANCE,
                $task->id,
                $task->article?->title ?? '—',
                $task->priority,
                $task->queue_rank,
                $task->created_at,
                route('admin.editorial-maintenance-queue'),
            ));

        $inbox = $inboxQuery->get()
            ->map(fn (InternalIssueReport $report) => $this->row(
                self::TYPE_INBOX,
                $report->id,
                $report->title,
                $report->priority,
                $report->queue_rank,
                $report->created_at,
                route('admin.internal-issue-reports.index'),
            ));

        return $maintenance->concat($inbox)
            ->sort(function (array $a, array $b) {
                if ($a['queue_rank'] !== null || $b['queue_rank'] !== null) {
                    return ($a['queue_rank'] ?? PHP_INT_MAX) <=> ($b['queue_rank'] ?? PHP_INT_MAX);
                }

                $priorityComparison = self::PRIORITY_SORT_WEIGHT[$a['priority']] <=> self::PRIORITY_SORT_WEIGHT[$b['priority']];

                return $priorityComparison !== 0 ? $priorityComparison : $a['created_at']->getTimestamp() <=> $b['created_at']->getTimestamp();
            })
            ->values();
    }

    public function moveUp(string $type, int $id): void
    {
        $this->swapWithNeighbor($type, $id, -1);
    }

    public function moveDown(string $type, int $id): void
    {
        $this->swapWithNeighbor($type, $id, 1);
    }

    private function swapWithNeighbor(string $type, int $id, int $direction): void
    {
        DB::transaction(function () use ($type, $id, $direction) {
            // lockedQueue() blocca ogni riga di entrambi i domini PRIMA di
            // leggerla (Codex #651, P1): due editor in concorrenza non
            // possono più leggere lo stesso snapshot non ancora rankato — il
            // secondo attende, poi rilegge lo stato già scritto dal primo.
            $ordered = $this->lockedQueue();

            $currentIndex = $ordered->search(fn (array $item) => $item['type'] === $type && $item['id'] === $id);

            if ($currentIndex === false) {
                throw new InvalidArgumentException("Elemento non trovato nella coda: {$type}#{$id}.");
            }

            $targetIndex = $currentIndex + $direction;

            if ($targetIndex < 0 || $targetIndex >= $ordered->count()) {
                // Già in cima/fondo: nessuno scambio possibile, non un
                // errore — lo stesso comportamento "no-op silenzioso" già
                // atteso da un pulsante disabilitato ai bordi della lista.
                // Verificato PRIMA di scrivere qualunque rank (Codex #651,
                // P2): scrivere prima e controllare dopo trasformava un
                // no-op documentato in una materializzazione permanente
                // dell'intera coda, facendo sì che un nuovo elemento futuro
                // senza rank (quindi teoricamente ad alta priorità) finisse
                // sempre in fondo invece di seguire l'ordine naturale.
                return;
            }

            // Materializza un queue_rank 1..N per OGNI riga attualmente in
            // coda, secondo l'ordine corrente — necessario perché finché
            // l'editor non è mai intervenuto nessuna riga ha un rank
            // esplicito, e uno scambio tra vicini non è definibile senza
            // numeri concreti su cui operare.
            $ordered->values()->each(function (array $item, int $index) {
                $this->updateRank($item['type'], $item['id'], $index + 1);
            });

            $current = $ordered[$currentIndex];
            $target = $ordered[$targetIndex];

            $this->updateRank($current['type'], $current['id'], $targetIndex + 1);
            $this->updateRank($target['type'], $target['id'], $currentIndex + 1);
        });
    }

    private function updateRank(string $type, int $id, int $rank): void
    {
        $modelClass = $this->modelClass($type);
        $modelClass::query()->whereKey($id)->update(['queue_rank' => $rank]);
    }

    /**
     * @return class-string<ArticleMaintenanceTask>|class-string<InternalIssueReport>
     */
    private function modelClass(string $type): string
    {
        return match ($type) {
            self::TYPE_MAINTENANCE => ArticleMaintenanceTask::class,
            self::TYPE_INBOX => InternalIssueReport::class,
            default => throw new InvalidArgumentException("Tipo di coda sconosciuto: {$type}."),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function row(string $type, int $id, string $title, string $priority, ?int $queueRank, $createdAt, string $toolUrl): array
    {
        return [
            'type' => $type,
            'id' => $id,
            'title' => $title,
            'priority' => $priority,
            'queue_rank' => $queueRank,
            'created_at' => $createdAt,
            'tool_url' => $toolUrl,
        ];
    }
}
