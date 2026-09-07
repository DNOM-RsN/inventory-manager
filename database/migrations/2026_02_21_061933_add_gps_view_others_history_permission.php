<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('permissions')->insert([
            'name' => 'Visualizar registros de otros (Historial GPS)',
            'slug' => 'inventory.gps.view_others_history',
            'module' => 'Inventario',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('permissions')
            ->where('slug', 'inventory.gps.view_others_history')
            ->delete();
    }
};
