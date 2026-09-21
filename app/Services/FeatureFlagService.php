<?php

namespace App\Services;

use App\Models\FeatureFlag;
use App\Models\FeatureFlagActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cantiere 99 (programma "100 cantieri Kairus"). Crea, attiva/disattiva e
 * riporta indietro i feature flag interni — ogni cambiamento tracciato in
 * FeatureFlagActivityLog, mai una scrittura silenziosa.
 */
class FeatureFlagService
{
    /**
     * Transazione (Codex #655, P2): senza, un fallimento nella scrittura
     * del log dopo l'insert del flag lascerebbe la riga in `feature_flags`
     * committata mentre create() solleva comunque un'eccezione — un
     * retry con la stessa chiave fallirebbe sul vincolo di unicità, e
     * l'audit trail (obbligatorio per ogni flag) non avrebbe alcuna riga
     * di creazione per quel flag.
     *
     * @param  array{key: string, label: string, description?: ?string, enabled?: bool}  $attributes
     */
    public function create(array $attributes, User $actor): FeatureFlag
    {
        return DB::transaction(function () use ($attributes, $actor) {
            $enabled = (bool) ($attributes['enabled'] ?? false);

            $flag = FeatureFlag::create([
                'key' => $attributes['key'],
                'label' => $attributes['label'],
                'description' => $attributes['description'] ?? null,
                'enabled' => $enabled,
            ]);

            FeatureFlagActivityLog::record(
                $flag,
                FeatureFlagActivityLog::ACTION_CREATED,
                null,
                $enabled,
                null,
                $actor->id,
            );

            return $flag;
        });
    }

    /**
     * Modifica label/descrizione senza toccare `key` (identificatore
     * stabile referenziato dal codice applicativo, mai rinominabile da
     * qui) né `enabled` (passa sempre da toggle(), così l'audit trail
     * resta un log accurato di CHI ha attivato/disattivato cosa, non
     * offuscato da una modifica di contenuto nello stesso metodo — stesso
     * principio già applicato da ContentDistributionDraftService::updateContent()).
     *
     * @param  array{label: string, description?: ?string}  $attributes
     */
    public function update(FeatureFlag $flag, array $attributes): FeatureFlag
    {
        $flag->update([
            'label' => $attributes['label'],
            'description' => $attributes['description'] ?? null,
        ]);

        return $flag->refresh();
    }

    /**
     * Idempotente: richiedere lo stato già corrente è un no-op che non
     * scrive un secondo log — un doppio submit dello stesso form non deve
     * sporcare l'audit trail. lockForUpdate() dentro una transazione
     * (stesso pattern di ContentDistributionDraftService::transition()):
     * senza, due richieste concorrenti sullo stesso flag potrebbero
     * entrambe leggere lo stato "vecchio" e scrivere due righe di log per
     * lo stesso cambiamento.
     */
    public function toggle(FeatureFlag $flag, bool $enabled, User $actor, ?string $reason = null): FeatureFlag
    {
        return DB::transaction(function () use ($flag, $enabled, $actor, $reason) {
            $locked = FeatureFlag::query()
                ->whereKey($flag->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->enabled === $enabled) {
                return $locked;
            }

            $fromEnabled = $locked->enabled;

            $locked->enabled = $enabled;
            $locked->save();

            FeatureFlagActivityLog::record(
                $locked,
                $enabled ? FeatureFlagActivityLog::ACTION_ENABLED : FeatureFlagActivityLog::ACTION_DISABLED,
                $fromEnabled,
                $enabled,
                $reason,
                $actor->id,
            );

            return $locked;
        });
    }

    /**
     * Annulla l'ULTIMO cambiamento registrato (non un ripristino a un
     * punto arbitrario nel tempo): riporta `enabled` al valore che quella
     * riga registra come `from_enabled`. Un rollback successivo annulla a
     * sua volta il rollback precedente (comportamento undo/redo standard
     * a singolo passo, prevedibile e sempre leggibile dall'audit trail).
     * Fallisce esplicitamente se l'unica riga esistente è la creazione
     * del flag (from_enabled sempre null lì): non c'è alcun cambiamento
     * da annullare, il flag è già nel suo stato iniziale.
     */
    public function rollback(FeatureFlag $flag, User $actor, ?string $reason = null): FeatureFlag
    {
        return DB::transaction(function () use ($flag, $actor, $reason) {
            $locked = FeatureFlag::query()
                ->whereKey($flag->id)
                ->lockForUpdate()
                ->firstOrFail();

            $lastChange = FeatureFlagActivityLog::query()
                ->where('feature_flag_id', $locked->id)
                ->whereNotNull('from_enabled')
                ->latest('created_at')
                ->latest('id')
                ->first();

            if (! $lastChange) {
                throw new InvalidArgumentException('Nessun cambiamento da annullare: il flag è ancora nel suo stato iniziale.');
            }

            $fromEnabled = $locked->enabled;
            $restoredEnabled = (bool) $lastChange->from_enabled;

            $locked->enabled = $restoredEnabled;
            $locked->save();

            FeatureFlagActivityLog::record(
                $locked,
                FeatureFlagActivityLog::ACTION_ROLLED_BACK,
                $fromEnabled,
                $restoredEnabled,
                $reason,
                $actor->id,
            );

            return $locked;
        });
    }
}
