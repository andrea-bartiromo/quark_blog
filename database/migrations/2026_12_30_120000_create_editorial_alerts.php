<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editorial_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 32);
            $table->unsignedBigInteger('subject_id');
            $table->uuid('revision');
            $table->char('fingerprint', 64);
            $table->json('finding');
            $table->timestamp('resolved_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['kind', 'subject_id']);
        });

        Schema::create('editorial_alert_receipts', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('revision');
            $table->primary(['user_id', 'revision']);
        });

        Schema::table('articles', fn (Blueprint $table) => $table->index('cover_image'));

        Schema::table('activity_log', function (Blueprint $table) {
            $table->json('details')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('activity_log', fn (Blueprint $table) => $table->dropColumn('details'));
        Schema::table('articles', fn (Blueprint $table) => $table->dropIndex(['cover_image']));
        Schema::dropIfExists('editorial_alert_receipts');
        Schema::dropIfExists('editorial_alerts');
    }
};
