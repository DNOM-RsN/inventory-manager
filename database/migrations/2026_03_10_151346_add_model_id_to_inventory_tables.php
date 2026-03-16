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
        Schema::table('gps_batches', function (Blueprint $table) {
            $table->foreignId('equipment_model_id')->after('name')->nullable()->constrained('equipment_models')->onDelete('set null');
        });

        Schema::table('gps_devices', function (Blueprint $table) {
            $table->foreignId('equipment_model_id')->after('imei')->nullable()->constrained('equipment_models')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gps_devices', function (Blueprint $table) {
            $table->dropForeign(['equipment_model_id']);
            $table->dropColumn('equipment_model_id');
        });

        Schema::table('gps_batches', function (Blueprint $table) {
            $table->dropForeign(['equipment_model_id']);
            $table->dropColumn('equipment_model_id');
        });
    }
};
