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
        Schema::create('sensors_document_installation', function (Blueprint $table) {
            $table->id();
            $table->foreignId('installation_document_id')->constrained('installation_documents')->onDelete('cascade');
            $table->string('sensor_type'); // SENSOR COMBUSTIBLE//BOTON PANICO//RPM//CAMARA//OTRO
            $table->string('serial_number')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sensors_document_installation');
    }
};
