<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cantiere 44 (programma "100 cantieri Kairus", dipende dai Cantieri
 * 42-43; decisione umana GO ricevuta il 2026-09-20 via AskUserQuestion —
 * vedi docs/KAIRUS_100_CANTIERI_TRACKING.md riga 44). Audit append-only di
 * ogni evento del passo 6 del protocollo editoriale
 * (docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md): assegnazione di un owner
 * editoriale, approvazione/revoca di un contenuto "Cosa sappiamo davvero",
 * e la decisione GO/NO-GO stessa verso il pilot pubblico reale — stesso
 * pattern append-only di feature_flag_activity_logs (Cantiere 99), mai
 * una riga modificata dopo l'inserimento: "sempre con audit trail, mai
 * silenziosamente" (docs/TRUST_LAYER_EDITORIAL_PROTOCOL.md, passo 6).
 *
 * Questa tabella NON introduce alcuna route pubblica né alcun contenuto
 * editoriale reale: resta dietro auth+editor come tutto il resto del
 * pilot. Registra solo la DECISIONE, non la pubblica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trust_pilot_launch_decisions', function (Blueprint $table) {
            $table->id();
            $table->string('action', 30);
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('trust_knowledge_statement_id')->nullable()->constrained()->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trust_pilot_launch_decisions');
    }
};
