<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cantiere 99 (programma "100 cantieri Kairus"). Audit append-only di
 * ogni cambiamento a un feature flag — stesso pattern già in uso da
 * `content_distribution_draft_activity_logs`/`comm_campaign_activity_logs`:
 * nessun updated_at, nessuna riga mai modificata dopo l'inserimento.
 * from_enabled/to_enabled (booleani, non stringhe di stato come le altre
 * tabelle di questo pattern) sono la base del rollback: annullare l'ultimo
 * cambiamento significa riportare `enabled` al valore che questa riga
 * registra come `from_enabled` — vedi FeatureFlagService::rollback().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flag_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_flag_id')->constrained('feature_flags')->cascadeOnDelete();
            $table->string('action', 20);
            $table->boolean('from_enabled')->nullable();
            $table->boolean('to_enabled')->nullable();
            $table->string('reason', 500)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index('feature_flag_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_flag_activity_logs');
    }
};
