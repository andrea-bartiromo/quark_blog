<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('search_console_queries', function (Blueprint $table) {
            $table->string('device', 16)->default('all')->index()->after('period_end');
        });

        Schema::table('search_console_import_coverage', function (Blueprint $table) {
            $table->string('device', 16)->default('all')->after('report_type');
            $table->dropUnique('scic_property_period_report_type_unique');
            $table->unique(
                ['property', 'period_start', 'period_end', 'report_type', 'device'],
                'scic_property_period_report_type_device_unique',
            );
        });
    }

    public function down(): void
    {
        if (DB::table('search_console_import_coverage')->where('device', '!=', 'all')->exists()
            || DB::table('search_console_queries')->where('device', '!=', 'all')->exists()) {
            throw new LogicException(
                'Rollback bloccato: esistono dati Search Console segmentati per device. '
                .'Rimuoverli o migrare esplicitamente i dati prima del rollback.'
            );
        }

        Schema::table('search_console_import_coverage', function (Blueprint $table) {
            $table->dropUnique('scic_property_period_report_type_device_unique');
            $table->unique(
                ['property', 'period_start', 'period_end', 'report_type'],
                'scic_property_period_report_type_unique',
            );
            $table->dropColumn('device');
        });

        Schema::table('search_console_queries', function (Blueprint $table) {
            $table->dropIndex(['device']);
            $table->dropColumn('device');
        });
    }
};
