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
        \Illuminate\Support\Facades\DB::table('permissions')->insert([
            'name' => 'Re-vincular GPS (Sobreescribir SIM)',
            'slug' => 'inventory.gps.override_link',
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
        \Illuminate\Support\Facades\DB::table('permissions')
            ->where('slug', 'inventory.gps.override_link')
            ->delete();
    }
};
