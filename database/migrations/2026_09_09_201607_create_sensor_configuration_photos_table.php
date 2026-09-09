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
        Schema::create('sensor_configuration_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sensor_document_installation_id')
                ->constrained('sensors_document_installation', 'id', 'fk_sensor_config_photo')
                ->onDelete('cascade');
            $table->string('photo_path');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sensor_configuration_photos');
    }
};
