<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('gps_devices', function (Blueprint $table) {
            $table->id();
            $table->string('imei')->unique();
            $table->string('model');
            $table->string('brand');
            $table->foreignId('sim_card_id')->nullable()->constrained('sim_cards')->nullOnDelete(); // Relación 1:1
            $table->foreignId('gps_batch_id')->nullable()->constrained('gps_batches')->onDelete('set null');
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->nullOnDelete();
            $table->string('box_code')->nullable();
            $table->string('status')->default('stock'); // stock, programmed, checked, damaged, pending_check, distributed, installed
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_devices');
    }
};
