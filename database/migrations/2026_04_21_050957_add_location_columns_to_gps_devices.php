<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gps_devices', function (Blueprint $table) {
            $table->foreignId('distribution_id')->nullable()->after('warehouse_id')->constrained('distributions')->onDelete('set null');
            $table->foreignId('distribution_point_id')->nullable()->after('distribution_id')->constrained('distribution_points')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gps_devices', function (Blueprint $table) {
            $table->dropForeign(['distribution_id']);
            $table->dropForeign(['distribution_point_id']);
            $table->dropColumn(['distribution_id', 'distribution_point_id']);
        });
    }
};
