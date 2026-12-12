<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_newsletter_editions', function (Blueprint $table) {
            $table->date('week')->primary();
            $table->longText('snapshot');
        });

        Schema::create('weekly_newsletter_deliveries', function (Blueprint $table) {
            $table->date('week');
            $table->unsignedBigInteger('subscriber_id');
            $table->string('status', 16)->default('pending');
            $table->timestamp('attempted_at')->nullable();
            $table->primary(['week', 'subscriber_id']);
            $table->foreign('week')->references('week')->on('weekly_newsletter_editions');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_newsletter_deliveries');
        Schema::dropIfExists('weekly_newsletter_editions');
    }
};
