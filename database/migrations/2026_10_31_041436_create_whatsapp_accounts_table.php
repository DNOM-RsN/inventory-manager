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
        Schema::create('whatsapp_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('session_id')->unique();
            $table->string('phone_number')->nullable();
            $table->string('type')->default('qr_baileys'); // qr_baileys, official_meta
            $table->string('status')->default('disconnected'); // disconnected, connecting, connected
            $table->unsignedInteger('daily_limit')->default(100);
            $table->unsignedInteger('sent_today')->default(0);
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamp('last_connected_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->json('meta_credentials')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_accounts');
    }
};
