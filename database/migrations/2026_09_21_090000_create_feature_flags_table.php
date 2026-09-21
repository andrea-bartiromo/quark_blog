<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cantiere 99 (programma "100 cantieri Kairus"): "Feature flag interne
 * (audit trail + rollback)". Registro di interruttori interni per il
 * codice applicativo (mai una preferenza lettore — quella resta in
 * localStorage, vedi kairus-study-mode del Cantiere 95) — permette di
 * spedire una funzionalità in produzione dietro un flag disattivato,
 * attivarla per tutti quando è pronta, e tornare rapidamente indietro
 * senza un deploy se qualcosa va storto. `key` è l'identificatore stabile
 * che il codice applicativo referenzia (mai rinominato: vedi
 * FeatureFlag::$fillable, `key` deliberatamente non aggiornabile da
 * FeatureFlagService::update()); `enabled` è l'unico stato mutabile,
 * ogni cambiamento tracciato in `feature_flag_activity_logs`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->unique();
            $table->string('label', 120);
            $table->text('description')->nullable();
            $table->boolean('enabled')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_flags');
    }
};
