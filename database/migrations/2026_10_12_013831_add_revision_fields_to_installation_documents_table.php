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
            $table->string('revision_category', 50)->nullable()->after('document_work_type');
            $table->text('revision_diagnostic')->nullable()->after('revision_category');
            $table->text('revision_solution')->nullable()->after('revision_diagnostic');
            $table->string('old_imei', 50)->nullable()->after('revision_solution');
            $table->string('new_imei', 50)->nullable()->after('old_imei');
            $table->json('revision_evidence_photos')->nullable()->after('new_imei');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('installation_documents', function (Blueprint $table) {
            $table->dropColumn([
                'revision_category',
                'revision_diagnostic',
                'revision_solution',
                'old_imei',
                'new_imei',
                'revision_evidence_photos',
            ]);
        });
    }
};
