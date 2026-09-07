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
        // Usamos DB facade para evitar depender del Modelo si este cambia o Spatie lanza error de Cache
        DB::table('roles')
            ->where('name', 'Employee')
            ->update(['name' => 'Empleado']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('roles')
            ->where('name', 'Empleado')
            ->update(['name' => 'Employee']);
    }
};
