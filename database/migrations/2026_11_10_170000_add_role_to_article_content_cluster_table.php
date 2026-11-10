<?php

use App\Models\ContentCluster;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Existing memberships are deliberately initialized as steps. Editorial
     * reclassification is a separate, explicit operation after deployment.
     */
    public function up(): void
    {
        Schema::table('article_content_cluster', function (Blueprint $table) {
            $table->string('role', 32)
                ->default(ContentCluster::MEMBERSHIP_ROLE_STEP)
                ->after('is_primary');

            $table->index(['content_cluster_id', 'role'], 'acc_cluster_role_index');
        });
    }

    /**
     * Do not run this down migration after any membership has been marked as
     * further_reading without an explicit editorial review: removing the role
     * would make incompatible code treat those articles as guided steps again.
     */
    public function down(): void
    {
        Schema::table('article_content_cluster', function (Blueprint $table) {
            $table->dropIndex('acc_cluster_role_index');
            $table->dropColumn('role');
        });
    }
};
