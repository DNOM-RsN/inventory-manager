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
            // Check if column exists to avoid errors on the real database where it was manually added
            if (! Schema::hasColumn('installation_documents', 'client_type')) {
                $table->string('client_type')->nullable()->after('client_id');
            }
            if (! Schema::hasColumn('installation_documents', 'folio')) {
                $table->integer('folio')->nullable();
            }
            if (! Schema::hasColumn('installation_documents', 'document_imei_written')) {
                $table->string('document_imei_written')->nullable();
            }
            if (! Schema::hasColumn('installation_documents', 'document_iccid_written')) {
                $table->string('document_iccid_written')->nullable();
            }
            if (! Schema::hasColumn('installation_documents', 'requires_monitoring_auth')) {
                $table->boolean('requires_monitoring_auth')->default(false);
            }
            if (! Schema::hasColumn('installation_documents', 'monitoring_authorized')) {
                $table->boolean('monitoring_authorized')->default(false);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installation_documents', function (Blueprint $table) {
            //
        });
    }
};
