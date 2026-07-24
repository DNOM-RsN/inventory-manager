<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('voucher_path');
            $table->string('invoice_number')->nullable()->after('payment_method');
            $table->string('invoice_path')->nullable()->after('invoice_number');
            $table->text('notes')->nullable()->after('invoice_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'invoice_number', 'invoice_path', 'notes']);
        });
    }
};
