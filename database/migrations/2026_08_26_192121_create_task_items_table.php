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
        Schema::create('task_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->onDelete('cascade');

            // Polimórfico (puede ser Material, Accessory, GpsDevice, SimCard)
            $table->morphs('itemable');

            // La cantidad asignada inicialmente al técnico para esta tarea
            $table->integer('assigned_quantity')->default(1);

            // La cantidad que el técnico reportó haber usado
            $table->integer('used_quantity')->default(0);

            // La cantidad que se retornó al almacén (si sobra)
            $table->integer('returned_quantity')->default(0);

            // Foto de evidencia al usarlo
            $table->string('evidence_photo_path')->nullable();

            // Notas del técnico
            $table->text('notes')->nullable();

            // Status del item en la tarea (assigned, used, returned)
            $table->string('status')->default('assigned');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_items');
    }
};
