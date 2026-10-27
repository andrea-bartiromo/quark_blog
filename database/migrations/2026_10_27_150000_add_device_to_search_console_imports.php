<?php

use IlluminateDatabaseMigrationsMigration;
use IlluminateDatabaseSchemaBlueprint;
use IlluminateSupportFacadesDB;
use IlluminateSupportFacadesSchema;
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
        // A rollback non può trasformare silenziosamente mobile/desktop/tablet
        // in una falsa riga aggregata. Richiede prima dati non segmentati.
        if (DB::table('search_console_import_coverage')
            ->where('device', '!=', 'all')
            ->exists()) {
            throw new LogicException(
                'Rollback bloccato: esistono coverage Search Console segmentate per device. '
                .'Rimuoverle o migrare esplicitamente i dati prima del rollback.'
            );
        }

        if (DB::table('search_console_queries')
            ->where('device', '!=', 'all')
            ->exists()) {
            throw new LogicException(
                'Rollback bloccato: esistono righe Search Console segmentate per device. '
                .'Rimuoverle o migrare esplicitamente i dati prima del rollback.'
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
