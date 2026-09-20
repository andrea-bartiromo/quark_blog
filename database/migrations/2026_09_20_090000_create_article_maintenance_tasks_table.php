<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cantiere 77 (programma "100 cantieri Kairus"). Coda con owner/priorità
 * per i candidati alla revisione stagionale emersi dal Cantiere 76
 * (EvergreenSeasonalAuditService). Un record per articolo, non un log:
 * `unique('article_id')` — quando un articolo diventa candidato una
 * prima volta ottiene UNA riga, che un editor porta a "done"/"dismissed";
 * non viene mai ricreata automaticamente per lo stesso articolo (nessuna
 * riapertura silenziosa, coerente con "mai un verdetto automatico" già
 * stabilito dal Cantiere 76).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_maintenance_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->unique()->constrained()->cascadeOnDelete();
            // Fascia di anzianità al momento della candidatura (snapshot):
            // stessi valori di EvergreenSeasonalAuditService::tierFor().
            $table->string('tier', 10);
            $table->string('status', 20)->default('pending');
            $table->string('priority', 10)->default('medium');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_maintenance_tasks');
    }
};
