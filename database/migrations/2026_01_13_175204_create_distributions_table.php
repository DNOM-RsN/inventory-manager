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
        Schema::create('distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade'); // Issuer (Admin/Supervisor)
            $table->foreignId('recipient_id')->constrained('users')->onDelete('cascade'); // Technician
            $table->string('destination')->nullable();
            $table->string('type')->nullable(); // 'internal', 'client', etc.
            $table->enum('status', ['pending', 'in_transit', 'distributed'])->default('in_transit');
            $table->integer('confirmed_returned_gps_count')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('distributions');
    }
};
