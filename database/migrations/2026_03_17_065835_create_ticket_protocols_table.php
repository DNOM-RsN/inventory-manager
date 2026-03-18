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
        Schema::create('ticket_protocols', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->cascadeOnDelete();
            
            // Timestamps of protocol lifecycle
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            
            // Current step in the wizard
            // Enum: 'exterior', 'reception', 'installation', 'diagnostic', 'replacement', 'solution', 'connections', 'final'
            $table->string('step_current')->default('exterior'); 
            
            // JSON structure for each stage
            $table->json('exterior_photos')->nullable();
            $table->json('reception_observations')->nullable();
            $table->json('installation_photos')->nullable();
            $table->json('diagnostic')->nullable();
            $table->json('solution')->nullable();
            $table->json('new_connections')->nullable();
            $table->json('final_photos')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_protocols');
    }
};
