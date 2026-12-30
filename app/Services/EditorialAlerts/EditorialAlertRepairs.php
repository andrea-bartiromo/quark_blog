<?php

namespace App\Services\EditorialAlerts;

use App\Models\EditorialAlert;
use App\Models\Media;
use App\Models\PublicLinkRepair;
use App\Models\User;
use App\Services\PublicPages\PublicLinkRepairService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class EditorialAlertRepairs
{
    public const STALE = 'Dati cambiati. Apri una nuova anteprima per questa voce.';

    public const VERIFIED = 'Correzione verificata.';

    public const MANUAL = 'Revisione manuale richiesta.';

    public function __construct(
        private readonly EditorialAlerts $alerts,
        private readonly EditorialAlertChecks $checks,
        private readonly PublicLinkRepairService $publicRepairs,
    ) {}

    public function apply(string $batch, array $entry, User $actor): string
    {
        abort_unless($actor->fresh()?->isEditor() === true, 403);
        $alert = EditorialAlert::findOrFail($entry['id']);

        try {
            if ($alert->kind === 'media') {
                return DB::transaction(fn () => $this->applyMedia($alert, $entry), 3);
            }

            if ($alert->kind === 'not_found') {
                // Use the native journal and atomic repair flow for each 404.
                $this->publicRepairs->apply($batch, $entry['plan'], $actor);
                $repair = PublicLinkRepair::where('batch', $batch)->where('hit_id', $alert->subject_id)->firstOrFail();
                if ($repair->outcome === 'verified') {
                    $this->alerts->verify404Repair($repair);

                    return self::VERIFIED;
                }

                return $repair->outcome === 'pending' ? $repair->details['result'] : self::STALE;
            }

            return self::MANUAL;
        } catch (HttpExceptionInterface $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);
            $message = 'Scrittura annullata. Ricontrolla la voce prima di riprovare.';
            $this->alerts->log($alert, $message, ['preview_changes' => $entry['changes']]);

            return $message;
        }
    }

    private function applyMedia(EditorialAlert $alert, array $entry): string
    {
        // Keep the lock order shared with MediaFindingRepair and with
        // editorial saves that refresh the finding after saving the subject.
        $current = $this->checks->mediaRows([$alert->subject_id], lock: true)[$alert->subject_id] ?? null;
        $alert = EditorialAlert::lockForUpdate()->findOrFail($alert->id);
        if ($alert->resolved_at !== null && $current === null) {
            return 'Correzione già verificata.';
        }
        if ($current === null || $alert->revision !== $entry['revision']
            || ! hash_equals($entry['fingerprint'], $this->alerts->fingerprint($current))) {
            $this->alerts->sync('media', $alert->subject_id, $current);
            $this->alerts->log($alert, self::STALE, ['preview_changes' => $entry['changes']]);

            return self::STALE;
        }

        $media = Media::findOrFail($alert->subject_id);
        if ($current['values'] === [] || ! $media->update($current['values'])) {
            throw new RuntimeException('Aggiornamento della scheda Media non riuscito.');
        }

        $remaining = $this->checks->mediaRows([$media->id], lock: true)[$media->id] ?? null;
        $this->alerts->sync('media', $media->id, $remaining);
        $result = $remaining === null ? self::VERIFIED : 'Modifica applicata. La scheda richiede ancora una verifica.';
        $this->alerts->log($alert, $result, ['changes' => $current['changes']]);

        return $result;
    }
}
