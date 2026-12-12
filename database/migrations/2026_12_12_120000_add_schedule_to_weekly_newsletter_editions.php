<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_newsletter_editions', function (Blueprint $table) {
            $table->string('fingerprint', 64)->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('scheduled_at')->nullable()->index();
            $table->dateTime('claimed_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->longText('test_recipients')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('weekly_newsletter_editions', function (Blueprint $table) {
            $table->dropIndex(['scheduled_at']);
            $table->dropColumn(['fingerprint', 'approved_by', 'approved_at', 'scheduled_at', 'claimed_at', 'cancelled_at', 'test_recipients']);
        });
    }
};
