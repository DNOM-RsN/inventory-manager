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
        Schema::create('gps_programming_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gps_device_id')->constrained('gps_devices')->cascadeOnDelete();
            $table->foreignId('sim_card_id')->constrained('sim_cards')->cascadeOnDelete();
            $table->json('gps_snapshot');
            $table->json('sim_snapshot');
            $table->timestamps();

            $table->unique(['user_id', 'gps_device_id']);
            $table->unique(['user_id', 'sim_card_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_programming_drafts');
    }
};
