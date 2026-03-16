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
        Schema::table('inventory_audit_items', function (Blueprint $table) {
            $table->renameColumn('expected_imei', 'expected_identifier');
            $table->renameColumn('scanned_imei', 'scanned_identifier');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventory_audit_items', function (Blueprint $table) {
            $table->renameColumn('expected_identifier', 'expected_imei');
            $table->renameColumn('scanned_identifier', 'scanned_imei');
        });
    }
};
