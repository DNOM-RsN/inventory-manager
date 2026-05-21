<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega los campos de CRM al módulo de ventas.
     */
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            // Estado del cliente en el embudo de ventas
            $table->string('crm_status')->default('prospecto')->after('is_active');

            // Número de WhatsApp para comunicación
            $table->string('whatsapp_number')->nullable()->after('crm_status');

            // Técnico que refirió al cliente (FK a users)
            $table->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete()->after('whatsapp_number');

            // Fecha acordada de pago (para el estado promesa_pago)
            $table->date('payment_promise_date')->nullable()->after('referred_by');

            // Última vez que el sistema realizó un seguimiento automático
            $table->timestamp('last_followup_at')->nullable()->after('payment_promise_date');
        });
    }

    /**
     * Revierte los campos de CRM.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropForeign(['referred_by']);
            $table->dropColumn([
                'crm_status',
                'whatsapp_number',
                'referred_by',
                'payment_promise_date',
                'last_followup_at',
            ]);
        });
    }
};
