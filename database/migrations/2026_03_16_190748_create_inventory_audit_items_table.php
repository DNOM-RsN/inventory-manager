<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_audit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_audit_id')->constrained('inventory_audits')->cascadeOnDelete();

            // Polymorphic reference - works for GpsDevice, SimCard, etc. in the future
            $table->string('device_type')->default('App\Models\GpsDevice');
            $table->unsignedBigInteger('device_id')->nullable();   // null = surplus (not in system)

            // What was expected vs. what was actually scanned
            $table->string('expected_imei')->nullable();            // IMEI from system snapshot
            $table->string('scanned_imei')->nullable();             // IMEI actually found physically
            $table->string('box_code')->nullable();                 // Box code if applicable

            // Result classification
            $table->enum('status', ['missing', 'matched', 'surplus'])->default('missing');

            $table->timestamps();

            $table->index(['inventory_audit_id', 'status']);
            $table->index('expected_imei');
            $table->index('box_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_audit_items');
    }
};
