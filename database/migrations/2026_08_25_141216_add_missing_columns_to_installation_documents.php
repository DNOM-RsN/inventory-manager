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
        Schema::table('installation_documents', function (Blueprint $table) {
            $table->string('document_cut_type')->nullable();
            $table->string('document_cut_location')->nullable();
            $table->string('document_cut_location_photo')->nullable();
            $table->string('document_final_vehicle_front')->nullable();
            $table->string('document_final_vehicle_rear')->nullable();
            $table->string('document_final_vehicle_right')->nullable();
            $table->string('document_final_vehicle_left')->nullable();
            $table->string('document_final_vehicle_cabin')->nullable();
            $table->string('document_final_vehicle_tachometer')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installation_documents', function (Blueprint $table) {
            $table->dropColumn([
                'document_cut_type',
                'document_cut_location',
                'document_cut_location_photo',
                'document_final_vehicle_front',
                'document_final_vehicle_rear',
                'document_final_vehicle_right',
                'document_final_vehicle_left',
                'document_final_vehicle_cabin',
                'document_final_vehicle_tachometer',
            ]);
        });
    }
};
