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
        Schema::table('client_contracts', function (Blueprint $table) {
            $table->foreignId('crm_external_device_id')
                ->nullable()
                ->after('gps_device_id')
                ->constrained('crm_external_devices')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('client_contracts', function (Blueprint $table) {
            $table->dropForeign(['crm_external_device_id']);
            $table->dropColumn('crm_external_device_id');
        });
    }
};
