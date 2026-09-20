<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cantiere 85 (programma "100 cantieri Kairus"): "Bozze newsletter/social
 * da contenuti approvati (no invio)". Decisione umana ricevuta il
 * 2026-09-20 (via AskUserQuestion) che autorizza esplicitamente questo
 * nuovo modello persistente — prima bloccato da
 * docs/SOCIAL_NEWSLETTER_OPERATIONAL_BOUNDARY.md come DESIGN_BLOCKED.
 *
 * Deliberatamente SEPARATO da `social_publications` (ledger di consegna
 * pending/processing/succeeded/retryable/failed) e da CommunicationCampaign
 * (dominio newsletter reale, con la propria identità UUID/titolo): qui è
 * solo la fase di STESURA/APPROVAZIONE del contenuto, nessuno stato
 * "published", nessuna chiamata provider, nessuna riga qui innesca mai un
 * invio reale — stesso principio già applicato al Cantiere 77
 * (article_maintenance_tasks) per non sovraccaricare un sistema con
 * semantica diversa.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_distribution_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20);
            $table->text('copy_text')->nullable();
            // Solo canali social (facebook/x/linkedin/other): generato via
            // UtmLinkGenerator, stesso servizio già in uso dal tool
            // "Distribuzione social" esistente — mai per il canale
            // newsletter, che non porta parametri UTM in questo progetto.
            $table->string('utm_link')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('cover_alt')->nullable();
            // Data di programmazione (Europe/Rome), non un timestamp
            // preciso: nessun meccanismo di invio esiste ancora, è solo un
            // target di pianificazione editoriale.
            $table->date('scheduled_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
            $table->index('article_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_distribution_drafts');
    }
};
