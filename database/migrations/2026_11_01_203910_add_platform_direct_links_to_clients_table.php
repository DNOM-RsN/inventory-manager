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
            $table->text('platform_direct_pc_link')->nullable()->after('platform_code');
            $table->text('platform_direct_mobile_link')->nullable()->after('platform_direct_pc_link');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn(['platform_direct_pc_link', 'platform_direct_mobile_link']);
        });
    }
};
