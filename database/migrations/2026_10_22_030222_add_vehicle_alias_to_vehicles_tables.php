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
        if (Schema::hasTable('gps_devices') && ! Schema::hasColumn('gps_devices', 'vehicle_alias')) {
            Schema::table('gps_devices', function (Blueprint $table) {
                $table->string('vehicle_alias')->nullable()->after('vehicle_model');
            });
        }

        if (Schema::hasTable('crm_external_devices') && ! Schema::hasColumn('crm_external_devices', 'vehicle_alias')) {
            Schema::table('crm_external_devices', function (Blueprint $table) {
                $table->string('vehicle_alias')->nullable()->after('vehicle_model');
            });
        }

        if (Schema::hasTable('installation_logs') && ! Schema::hasColumn('installation_logs', 'vehicle_alias')) {
            Schema::table('installation_logs', function (Blueprint $table) {
                $table->string('vehicle_alias')->nullable()->after('vehicle_model');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('gps_devices') && Schema::hasColumn('gps_devices', 'vehicle_alias')) {
            Schema::table('gps_devices', function (Blueprint $table) {
                $table->dropColumn('vehicle_alias');
            });
        }

        if (Schema::hasTable('crm_external_devices') && Schema::hasColumn('crm_external_devices', 'vehicle_alias')) {
            Schema::table('crm_external_devices', function (Blueprint $table) {
                $table->dropColumn('vehicle_alias');
            });
        }

        if (Schema::hasTable('installation_logs') && Schema::hasColumn('installation_logs', 'vehicle_alias')) {
            Schema::table('installation_logs', function (Blueprint $table) {
                $table->dropColumn('vehicle_alias');
            });
        }
    }
};
