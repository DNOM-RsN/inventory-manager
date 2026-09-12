<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('sale_type')->nullable()->after('status'); // venta, servicio, venta_especial, prospecto
            $table->text('void_reason')->nullable()->after('sale_type');
            $table->timestamp('voided_at')->nullable()->after('void_reason');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
        });

        // Insertar el permiso sales.void
        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'Anular Ventas',
            'slug' => 'sales.void',
            'module' => 'sales',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Asignarlo al rol Administrador automáticamente
        $adminRoleId = DB::table('roles')->where('name', 'like', '%dmin%')->value('id');
        if ($adminRoleId) {
            DB::table('permission_role')->insert([
                'role_id' => $adminRoleId,
                'permission_id' => $permissionId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropForeign(['voided_by']);
            $table->dropColumn(['sale_type', 'void_reason', 'voided_at', 'voided_by']);
        });

        DB::table('permission_role')
            ->whereIn('permission_id', function ($q) {
                $q->select('id')->from('permissions')->where('slug', 'sales.void');
            })->delete();

        DB::table('permissions')->where('slug', 'sales.void')->delete();
    }
};
