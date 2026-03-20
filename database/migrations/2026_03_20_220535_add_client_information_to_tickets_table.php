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
        Schema::table('tickets', function (Blueprint $table) {
            $table->enum('client_type', ['financiera', 'interno', 'externo'])->default('interno')->after('assigned_to');
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete()->after('client_type');
            $table->string('client_name')->nullable()->after('client_id');
            $table->string('location')->nullable()->after('client_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropForeign(['client_id']);
            $table->dropColumn(['client_type', 'client_id', 'client_name', 'location']);
        });
    }
};
