<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_link_repairs', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch');
            $table->unsignedBigInteger('hit_id');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('outcome', 20);
            $table->json('details');
            $table->timestamp('created_at');
            $table->unique(['batch', 'hit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_link_repairs');
    }
};
