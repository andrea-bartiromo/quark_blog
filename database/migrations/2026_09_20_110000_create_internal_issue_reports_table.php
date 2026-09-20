<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cantiere 88 (programma "100 cantieri Kairus"): "Inbox interna issue
 * editoriali/tecniche" — ispezione diretta ha confermato che non esiste
 * alcuna infrastruttura per segnalare problemi che non siano già uno dei
 * domini esistenti (ArticleMaintenanceTask è specifico per la revisione
 * stagionale evergreen del Cantiere 76, Project/ProjectTask è pensato per
 * roadmap dev/pubblicazione con sync GitHub — semantica diversa, stesso
 * principio anti-sovraccarico già applicato al Cantiere 77). Un editor
 * segnala qui un problema — di contenuto (es. un fatto da verificare,
 * un link rotto) o tecnico (es. un bug del pannello) — non collegato a
 * nessun flusso automatico esistente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_issue_reports', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20);
            $table->string('title');
            $table->text('description')->nullable();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('open');
            $table->string('priority', 10)->default('medium');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_issue_reports');
    }
};
