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
        Schema::table('clients', function (Blueprint $table) {
            $table->string('platform_company')->nullable()->default('fleet.fchn')->after('platform_password');
            $table->string('platform_code')->nullable()->after('platform_company');
            $table->string('platform_url')->nullable()->default('GPS Control')->after('platform_code');
            $table->string('platform_pc_url')->nullable()->after('platform_url');
            $table->string('platform_mobile_url')->nullable()->after('platform_pc_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn([
                'platform_company',
                'platform_code',
                'platform_url',
                'platform_pc_url',
                'platform_mobile_url',
            ]);
        });
    }
};
