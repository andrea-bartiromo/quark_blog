<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analysis_check_runs', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 80);
            $table->string('code_revision', 64)->nullable();
            $table->json('options')->nullable();
            $table->json('controls');
            $table->json('comparison')->nullable();
            $table->string('status', 20);
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['scope', 'status', 'completed_at']);
        });

        Schema::create('analysis_check_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_check_run_id')->constrained()->cascadeOnDelete();
            $table->string('finding_key', 600);
            $table->string('domain', 80);
            $table->string('technical_state', 24);
            $table->timestamp('first_detected_at')->nullable();
            $table->timestamp('last_detected_at')->nullable();
            $table->json('payload');
            $table->timestamps();

            $table->unique(['analysis_check_run_id', 'finding_key'], 'analysis_check_result_run_finding_unique');
            $table->index(['domain', 'finding_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analysis_check_results');
        Schema::dropIfExists('analysis_check_runs');
    }
};
