<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('client_contract_id')->nullable()->after('client_id')->constrained('client_contracts')->nullOnDelete();
        });

        // Lógica para retrocompatibilidad: Asignar los pagos existentes al último contrato del cliente.
        $payments = DB::table('payments')->whereNull('client_contract_id')->get();
        foreach ($payments as $payment) {
            $latestContract = DB::table('client_contracts')
                ->where('client_id', $payment->client_id)
                ->orderBy('created_at', 'desc')
                ->first();
                
            if ($latestContract) {
                DB::table('payments')
                    ->where('id', $payment->id)
                    ->update(['client_contract_id' => $latestContract->id]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['client_contract_id']);
            $table->dropColumn('client_contract_id');
        });
    }
};
