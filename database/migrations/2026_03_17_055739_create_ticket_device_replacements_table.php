<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_device_replacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('old_gps_id')->nullable()->constrained('gps_devices')->nullOnDelete();
            $table->foreignId('new_gps_id')->nullable()->constrained('gps_devices')->nullOnDelete();
            $table->string('old_imei')->nullable();
            $table->string('new_imei')->nullable();
            $table->string('old_iccid')->nullable();
            $table->string('new_iccid')->nullable();
            $table->text('reason');
            $table->string('imei_photo_path')->nullable();
            $table->string('iccid_photo_path')->nullable();
            $table->foreignId('requested_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_device_replacements');
    }
};
