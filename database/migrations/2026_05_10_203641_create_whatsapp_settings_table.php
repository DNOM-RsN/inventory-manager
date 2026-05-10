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
        Schema::create('whatsapp_settings', function (Blueprint $table) {
            $table->id();

            // --- Canal B: Credenciales API Oficial de WhatsApp ---
            $table->text('official_access_token')->nullable();
            $table->string('official_phone_number_id')->nullable();
            $table->string('official_verify_token')->nullable();

            // --- Canal A: Estado de conexión del Bot QR ---
            // El microservicio Node.js actualizará este campo vía API
            $table->string('qr_connection_status')->default('disconnected');
            $table->timestamp('qr_last_connected_at')->nullable();

            // --- Toggles de Automatización ---
            // Controlan los Cron Jobs del Canal A (QR) y respuestas automáticas Canal B
            $table->boolean('toggle_payment_reminders')->default(false);
            $table->boolean('toggle_promise_reminders')->default(false);
            $table->boolean('toggle_postventa_checkin')->default(false);
            $table->boolean('toggle_auto_menu_response')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_settings');
    }
};
