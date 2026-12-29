<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_slug_locks', function (Blueprint $table) {
            $table->string('slug')->primary();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_slug_locks');
    }
};
