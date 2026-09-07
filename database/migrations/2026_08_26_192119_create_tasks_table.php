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
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type'); // nueva_instalacion, migracion, revision
            $table->text('description')->nullable();
            $table->string('status')->default('pending'); // pending, in_progress, completed, cancelled

            // Un técnico o varios? "DONDE SELECCIONAMOS A 1 o varios TECNICO"
            // Si son varios necesitamos tabla pivote. Lo más simple si no es muy complejo es una pivote, pero el usuario dice "seleccionamos a 1 o varios tecnico".
            // Para mantenerlo simple primero, pondremos created_by. Los técnicos estarán en la tabla pivote task_technician

            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');

            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();
        });

        // Pivot for technicians
        Schema::create('task_technician', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('task_technician');
        Schema::dropIfExists('tasks');
    }
};
