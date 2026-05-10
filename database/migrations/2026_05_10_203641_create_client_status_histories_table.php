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
        Schema::create('client_status_histories', function (Blueprint $table) {
            $table->id();

            // Cliente al que pertenece el historial
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();

            // Usuario que realizó el cambio de estado
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();

            // Estado anterior y nuevo estado del CRM
            $table->string('old_status')->nullable();
            $table->string('new_status');

            // Notas opcionales del cambio (ej. motivo de rechazo)
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('client_status_histories');
    }
};
