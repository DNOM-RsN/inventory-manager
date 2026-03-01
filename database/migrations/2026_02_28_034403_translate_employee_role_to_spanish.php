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
        // Usamos DB facade para evitar depender del Modelo si este cambia o Spatie lanza error de Cache
        \Illuminate\Support\Facades\DB::table('roles')
            ->where('name', 'Employee')
            ->update(['name' => 'Empleado']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        \Illuminate\Support\Facades\DB::table('roles')
            ->where('name', 'Empleado')
            ->update(['name' => 'Employee']);
    }
};
