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
        Schema::create('distribution_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('distribution_drop_id')->constrained('distribution_drops')->cascadeOnDelete();
            $table->enum('type', ['gps', 'material']);
            $table->foreignId('item_id'); // Polymorphic-ish: ID of GpsDevice or Material
            $table->integer('quantity')->default(1);
            $table->string('reason')->nullable(); // 'revision', 'unused', etc.
            $table->timestamp('confirmed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distribution_returns');
    }
};
