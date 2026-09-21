<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cantiere 99 (programma "100 cantieri Kairus"). Interruttore interno per
 * il codice applicativo — mai una preferenza lettore (quella resta in
 * localStorage, vedi kairus-study-mode del Cantiere 95). `key` è
 * l'identificatore stabile che il codice applicativo referenzia via
 * self::enabled($key): mai esposto a modifica dopo la creazione (si legga
 * FeatureFlagService::update()), per non rompere silenziosamente un
 * `if (FeatureFlag::enabled('...'))` altrove nel codice.
 */
class FeatureFlag extends Model
{
    protected $fillable = [
        'key',
        'label',
        'description',
        'enabled',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    public function activityLogs(): HasMany
    {
        return $this->hasMany(FeatureFlagActivityLog::class)->latest('created_at')->latest('id');
    }

    /**
     * Punto d'ingresso per il codice applicativo che deve sapere se una
     * funzionalità dietro flag è attiva. Un flag inesistente è sempre
     * considerato disattivato (mai un errore): lo stesso `if` può essere
     * scritto in produzione prima ancora che il flag venga creato in
     * admin, senza eccezioni a runtime.
     */
    public static function enabled(string $key): bool
    {
        return (bool) static::query()->where('key', $key)->value('enabled');
    }
}
