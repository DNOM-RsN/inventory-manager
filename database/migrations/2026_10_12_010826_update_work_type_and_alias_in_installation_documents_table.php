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
        Schema::table('installation_documents', function (Blueprint $table) {
            $table->string('document_work_type', 50)->default('new_installation')->change();
            $table->text('document_name_alias_text')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installation_documents', function (Blueprint $table) {
            $table->enum('document_work_type', ['migration', 'new_installation'])->default('new_installation')->change();
            $table->text('document_name_alias_text')->nullable(false)->change();
        });
    }
};
