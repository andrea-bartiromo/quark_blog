<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('not_found_daily_hits', function (Blueprint $table) {
            $table->date('day');
            $table->char('path_hash', 64);
            $table->unsignedBigInteger('hits');
            $table->primary(['day', 'path_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_daily_hits');
    }
};
