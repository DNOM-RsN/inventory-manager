<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds columns that were consolidated into `create_distribution_drops_table`
     * but may be missing from existing databases.
     */
    public function up(): void
    {
        Schema::table('distribution_drops', function (Blueprint $table) {
            if (! Schema::hasColumn('distribution_drops', 'verification_code')) {
                $table->string('verification_code')->nullable()->after('location_name');
            }
            if (! Schema::hasColumn('distribution_drops', 'status')) {
                $table->string('status')->default('pending')->after('verification_code');
            }
            if (! Schema::hasColumn('distribution_drops', 'returned_gps_count')) {
                $table->integer('returned_gps_count')->default(0)->after('status');
            }
            if (! Schema::hasColumn('distribution_drops', 'confirmed_at')) {
                $table->timestamp('confirmed_at')->nullable()->after('returned_gps_count');
            }
            if (! Schema::hasColumn('distribution_drops', 'distribution_point_id')) {
                $table->foreignId('distribution_point_id')->nullable()->constrained('distribution_points')->nullOnDelete()->after('distribution_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distribution_drops', function (Blueprint $table) {
            $table->dropColumn(['verification_code', 'status', 'returned_gps_count', 'confirmed_at']);
            $table->dropForeignIdFor('distribution_point_id');
        });
    }
};
