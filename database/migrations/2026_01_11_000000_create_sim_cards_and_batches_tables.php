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
        Schema::create('sim_card_batches', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., "PGEXTRUPH10R"
            $table->string('brand')->nullable();
            $table->integer('quantity')->default(0);
            $table->date('received_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sim_cards', function (Blueprint $table) {
            $table->id();

            // Minimal Details
            $table->string('box_no')->nullable(); // Box No.
            $table->string('iccid')->unique(); // IccId (Primary identifier)

            // Status & Management
            $table->string('sim_status')->default('pending_reception'); // pending_reception, stock, active, inactive

            // Relations
            $table->foreignId('batch_id')->constrained('sim_card_batches')->onDelete('cascade');
            $table->foreignId('warehouse_id')->nullable()->constrained('warehouses')->onDelete('set null');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sim_cards');
        Schema::dropIfExists('sim_card_batches');
    }
};
