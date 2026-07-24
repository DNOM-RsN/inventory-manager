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
        Schema::table('client_status_histories', function (Blueprint $table) {
            $table->foreignId('client_contract_id')->nullable()->constrained('client_contracts')->nullOnDelete()->after('client_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('client_status_histories', function (Blueprint $table) {
            $table->dropForeign(['client_contract_id']);
            $table->dropColumn('client_contract_id');
        });
    }
};
