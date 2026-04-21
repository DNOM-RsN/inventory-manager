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
        Schema::table('distributions', function (Blueprint $table) {
            // Quitamos la restricción de llave foránea para que pueda ser polimórfico
            $table->dropForeign(['source_id']);
            
            // Añadimos el tipo de fuente
            $table->string('source_type')->nullable()->after('source_id');
        });

        // Actualizamos registros existentes (si los hay) para que apunten a DistributionPoint por defecto
        \Illuminate\Support\Facades\DB::table('distributions')
            ->whereNotNull('source_id')
            ->whereNull('source_type')
            ->update(['source_type' => 'App\Models\DistributionPoint']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('distributions', function (Blueprint $table) {
            $table->dropColumn('source_type');
            
            // Intentar restaurar la FK (esto podría fallar si hay datos de Warehouse, por eso es el down)
            $table->foreign('source_id')->references('id')->on('distribution_points')->onDelete('set null');
        });
    }
};
