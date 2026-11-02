<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_console_pages', function (Blueprint $table) {
            $table->id();
            $table->string('property', 255);
            $table->string('page_url', 500);
            $table->unsignedInteger('clicks');
            $table->unsignedInteger('impressions');
            $table->decimal('ctr', 6, 4);
            $table->decimal('position', 6, 2);
            $table->date('period_start');
            $table->date('period_end');
            $table->string('device', 16)->default('all');
            $table->string('report_type', 20)->default('page_only');
            $table->string('import_batch', 64);
            $table->timestamp('imported_at');

            $table->index(
                ['property', 'period_start', 'period_end', 'device', 'report_type'],
                'scpage_property_period_device_report_idx',
            );
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('search_console_pages')
            && DB::table('search_console_pages')->exists()) {
            throw new \LogicException(
                'Rollback bloccato: esistono dati Search Console page-only. '
                .'Rimuoverli o migrare esplicitamente i dati prima del rollback.'
            );
        }

        Schema::dropIfExists('search_console_pages');
    }
};
