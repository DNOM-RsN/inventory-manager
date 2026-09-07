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
        Schema::create('installation_documents', function (Blueprint $table) {
            $table->id();
            // LAS COLUMNAS PARA EL PROTOCOLO
            $table->foreignId('technical_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('client_id')->nullable()->constrained()->onDelete('set null');
            // Tipo de trabajo / Servicio
            $table->enum('document_work_type', ['migration', 'new_installation'])->default('new_installation');
            // Exteriores
            $table->string('document_vehicle_front')->nullable();
            $table->string('document_vehicle_rear')->nullable();
            $table->string('document_vehicle_right')->nullable();
            $table->string('document_vehicle_left')->nullable();
            $table->string('document_vehicle_cabin')->nullable();
            $table->string('document_vehicle_tachometer')->nullable();
            $table->enum('document_status_tachometer', ['functional', 'non_functional'])->default('functional');
            // DATOS DEL VEHICULO Y DISPOSITIVO (TEXTO - PASO 1)
            $table->text('document_device_type')->nullable();
            $table->text('document_device_model')->nullable();
            $table->text('document_plate')->nullable();
            $table->text('document_type')->nullable();
            $table->text('document_brand')->nullable();
            $table->text('document_model')->nullable();
            $table->text('document_year')->nullable();

            // DATOS DEL VEHICULO - PROTOCOLO (FOTOS)
            $table->string('document_plate_photo')->nullable();
            $table->string('document_type_photo')->nullable();
            $table->string('document_brand_photo')->nullable();
            $table->string('document_model_photo')->nullable();
            $table->string('document_year_photo')->nullable();
            $table->string('document_vin')->nullable();
            $table->string('document_alias')->nullable();
            $table->text('document_name_alias_text');
            // DATOS DEL DISPOSITIVO - PROTOCOLO
            $table->string('document_modelo')->nullable();
            $table->string('document_modelgps')->nullable();
            $table->string('document_devicegps_photo')->nullable(); // Adding because devicegps is used in step 11
            $table->string('document_imeigps')->nullable();
            $table->string('document_iccid')->nullable();
            $table->text('document_observation_general')->nullable();

            // Estado
            $table->enum('status', ['pending', 'completed'])->default('pending');

            $table->timestamps();
            // $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('installation_documents');
    }
};
