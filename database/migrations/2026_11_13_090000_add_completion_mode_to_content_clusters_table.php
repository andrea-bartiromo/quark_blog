<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_clusters', function (Blueprint $table) {
            // Historical literal: executable before switching application code.
            $table->string('completion_mode', 20)->default('automatic');
        });
    }

    public function down(): void
    {
        if (DB::table('content_clusters')
            ->where(function ($query) {
                $query->whereNull('completion_mode')
                    ->orWhere('completion_mode', '!=', 'automatic');
            })
            ->exists()) {
            throw new LogicException('Rollback bloccato: esistono modalita di conclusione diverse da automatic. La decisione editoriale deve essere risolta prima del rollback.');
        }

        Schema::table('content_clusters', function (Blueprint $table) {
            $table->dropColumn('completion_mode');
        });
    }
};
