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
        Schema::create('mass_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('type'); // 'sync', 'history_import'
            $table->string('filename')->nullable();
            $table->integer('row_count')->default(0);
            $table->longText('raw_data')->nullable(); // Almacenamiento "en texto" de las 20k+ líneas
            $table->json('summary')->nullable(); // Resumen (éxitos, errores, etc)
            $table->timestamps();
            
            $table->index('type');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mass_sync_logs');
    }
};
