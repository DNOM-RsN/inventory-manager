<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\AppSetting;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Eliminar columnas redundantes
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'platform_company',
                'platform_url',
                'platform_pc_url',
                'platform_mobile_url',
            ]);
        });

        // 2. Insertar valores globales por defecto
        $defaults = [
            'platform_default_company' => 'fleet.fchn',
            'platform_default_name' => 'GPS Control',
            'platform_default_pc_url' => 'https://gps.gpscontrol.com',
            'platform_default_mobile_url' => 'https://m.gpscontrol.com',
        ];

        foreach ($defaults as $key => $value) {
            AppSetting::firstOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->string('platform_company')->nullable()->default('fleet.fchn')->after('platform_password');
            $table->string('platform_url')->nullable()->default('GPS Control')->after('platform_company');
            $table->string('platform_pc_url')->nullable()->after('platform_url');
            $table->string('platform_mobile_url')->nullable()->after('platform_pc_url');
        });

        AppSetting::whereIn('key', [
            'platform_default_company',
            'platform_default_name',
            'platform_default_pc_url',
            'platform_default_mobile_url',
        ])->delete();
    }
};
