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
            $table->string('vehicle_plate')->nullable()->after('status');
            $table->string('vehicle_model')->nullable()->after('vehicle_plate');
            $table->timestamp('platform_installed_at')->nullable()->after('vehicle_model');
            $table->timestamp('last_sync_at')->nullable()->after('platform_installed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gps_devices', function (Blueprint $table) {
            $table->dropColumn(['vehicle_plate', 'vehicle_model', 'platform_installed_at', 'last_sync_at']);
        });
    }
};
