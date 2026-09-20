<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cantiere 90 (programma "100 cantieri Kairus"): "Coda priorità
 * modificabile dall'editor" — la coda di manutenzione (Cantiere 77) e
 * l'inbox interna (Cantiere 88) hanno già una priorità low/medium/high
 * ciascuna nel proprio dominio, ma nessuna colonna permette di ordinare
 * un elemento dell'una PRIMA o DOPO un elemento dell'altra in un'unica
 * coda di lavoro. queue_rank è quel numero condiviso: null finché
 * l'editor non interviene esplicitamente (EditorialPriorityQueueService
 * lo assegna lazily alla prima azione, stesso principio già usato da
 * EditorialMaintenanceQueueService::syncNewCandidates() per non forzare
 * scritture premature).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_maintenance_tasks', function (Blueprint $table) {
            $table->unsignedInteger('queue_rank')->nullable()->after('priority');
        });

        Schema::table('internal_issue_reports', function (Blueprint $table) {
            $table->unsignedInteger('queue_rank')->nullable()->after('priority');
        });
    }

    public function down(): void
    {
        Schema::table('article_maintenance_tasks', function (Blueprint $table) {
            $table->dropColumn('queue_rank');
        });

        Schema::table('internal_issue_reports', function (Blueprint $table) {
            $table->dropColumn('queue_rank');
        });
    }
};
