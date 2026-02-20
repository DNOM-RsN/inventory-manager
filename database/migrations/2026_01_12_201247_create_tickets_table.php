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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Creador
            $table->foreignId('assigned_to')->nullable()->constrained('users')->onDelete('set null'); // Técnico
            $table->string('subject');
            $table->text('description');
            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('low');
            $table->enum('status', ['open', 'pending', 'in_process', 'resolved', 'closed'])->default('open');

            // Relación polimórfica (El ticket puede ser sobre un GPS o una SIM)
            $table->nullableMorphs('asset');

            // Additional details
            $table->string('image_path')->nullable();
            $table->string('license_plate')->nullable();
            $table->string('imei')->nullable(); // IMEI separate from asset if needed or pre-asset
            $table->string('vehicle_info')->nullable();
            $table->string('cut_type')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
