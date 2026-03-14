<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technician_assignment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_assignment_id')->constrained()->onDelete('cascade');
            $table->string('item_type'); // gps | sim | material
            $table->unsignedBigInteger('item_id');
            $table->integer('quantity')->default(1); // Para materiales que se miden por cantidad
            $table->string('status')->default('assigned'); // assigned | returned
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            $table->index(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_assignment_items');
    }
};
