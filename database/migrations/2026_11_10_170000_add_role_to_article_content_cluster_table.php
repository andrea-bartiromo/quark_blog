<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;

return new class extends Migration
{
    /**
     * Existing memberships are deliberately initialized as steps. These
     * literals make the migration executable from the staged candidate
     * release before code is switched, without depending on model constants.
     * Editorial reclassification is a separate, explicit operation.
     */
    public function up(): void
    {
        Schema::table('article_content_cluster', function (Blueprint $table) {
            $table->string('role', 32)
                ->default('step')
                ->after('is_primary');

            $table->index(['content_cluster_id', 'role'], 'acc_cluster_role_index');
        });
    }

    /**
     * Do not run this down migration while any non-step role exists:
     * removing the column would make incompatible code treat those articles
     * as guided steps again.
     */
    public function down(): void
    {
        if (DB::table('article_content_cluster')
            ->where(function ($query) {
                $query->whereNull('role')->orWhere('role', '!=', 'step');
            })
            ->exists()) {
            throw new \LogicException('Rollback bloccato: esistono ruoli diversi da step. Decidi esplicitamente come trattarli prima di rimuovere il ruolo.');
        }

        Schema::table('article_content_cluster', function (Blueprint $table) {
            $table->dropIndex('acc_cluster_role_index');
            $table->dropColumn('role');
        });
    }
};
