<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_newsletter_editions', function (Blueprint $table) {
            $table->longText('cancelled_schedule')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('weekly_newsletter_editions', function (Blueprint $table) {
            $table->dropColumn('cancelled_schedule');
        });
    }
};
