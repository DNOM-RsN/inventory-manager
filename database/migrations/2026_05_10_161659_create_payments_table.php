<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabla de pagos registrados y validados manualmente en el CRM.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            // Cliente al que pertenece el pago
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();

            // Usuario admin que validó el pago
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();

            // Monto del pago registrado
            $table->decimal('amount', 10, 2)->nullable();

            // Estado: pendiente, comprobante_recibido, validado, rechazado
            $table->string('status')->default('pendiente');

            // Ruta del comprobante recibido vía WhatsApp
            $table->string('voucher_path')->nullable();

            // Período del pago (mes/año de la mensualidad)
            $table->string('period')->nullable();

            // Fecha y hora en que el admin validó el pago
            $table->timestamp('validated_at')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Revierte la tabla de pagos.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
