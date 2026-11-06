<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seasonal_themes', function (Blueprint $table): void {
            $table->id();
            $table->string('theme', 64);
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('enabled')->default(false);
            $table->unsignedInteger('priority')->default(100);
            $table->timestamp('manual_disabled_at')->nullable();
            $table->foreignId('manual_disabled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['enabled', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seasonal_themes');
    }
};
