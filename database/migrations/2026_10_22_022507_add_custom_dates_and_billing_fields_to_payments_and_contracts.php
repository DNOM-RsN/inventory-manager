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
        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('subtotal', 10, 2)->nullable()->after('amount');
            $table->decimal('tax_amount', 10, 2)->nullable()->after('subtotal');
            $table->date('invoice_date')->nullable()->after('invoice_path');
            $table->date('period_start')->nullable()->after('period');
            $table->date('period_end')->nullable()->after('period_start');
        });

        Schema::table('client_contracts', function (Blueprint $table) {
            $table->unsignedTinyInteger('billing_day')->nullable()->after('next_payment_date');
            $table->date('last_invoiced_at')->nullable()->after('billing_day');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'tax_amount', 'invoice_date', 'period_start', 'period_end']);
        });

        Schema::table('client_contracts', function (Blueprint $table) {
            $table->dropColumn(['billing_day', 'last_invoiced_at']);
        });
    }
};
