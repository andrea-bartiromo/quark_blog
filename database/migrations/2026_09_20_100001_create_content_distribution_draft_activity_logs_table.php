<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cantiere 85 (programma "100 cantieri Kairus"). Audit append-only delle
 * transizioni di stato di una bozza di distribuzione — stesso pattern già
 * in uso da `comm_campaign_activity_logs`
 * (CommunicationCampaignActivityLog): nessun updated_at, nessuna riga mai
 * modificata dopo l'inserimento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_distribution_draft_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_id')->constrained('content_distribution_drafts')->cascadeOnDelete();
            $table->string('action', 30);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index('draft_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_distribution_draft_activity_logs');
    }
};
