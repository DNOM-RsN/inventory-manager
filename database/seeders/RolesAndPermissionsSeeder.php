<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Services\RolePermissionCacheService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Permisos agrupados por módulo.
     */
    protected array $modulePermissions = [
        'users' => ['view', 'create', 'edit', 'delete'],
        'roles' => ['view', 'create', 'edit', 'delete'],
        'gps_devices' => ['view', 'create', 'edit', 'delete', 'validate', 'sync', 'mass_program'],
        'gps_batches' => ['view', 'create', 'edit', 'delete', 'auto_validate'],
        'sim_cards' => ['view', 'create', 'edit', 'delete', 'validate', 'auto_validate'],
        'materials' => ['view', 'create', 'edit', 'delete'],
        'accessories' => ['view', 'create', 'edit', 'delete'],
        'inventory' => ['view', 'validate'],
        'distributions' => ['view', 'create', 'create_from_warehouse', 'create_from_point', 'validate', 'edit', 'delete', 'assign_others'],
        'distribution_points' => ['view', 'create', 'edit', 'delete'],
        'clients' => ['view', 'create', 'edit', 'delete'],
        'sales' => ['view', 'create', 'edit', 'delete', 'void'],
        'contract_types' => ['view', 'create', 'edit', 'delete'],
        'tickets' => ['view', 'create', 'edit', 'delete', 'delete_message'],
        'tasks' => ['view', 'create', 'edit', 'delete'],
        'tecnicos' => ['lista', 'asignar', 'perfil', 'asignaciones'],
        'reports' => ['view', 'installations', 'export'],
        'installation_documents' => ['view', 'authorize', 'export', 'create', 'edit', 'delete', 'manage'],
        'tecnico_installations' => ['view', 'create'],
        'settings' => ['view', 'update'],
        'whatsapp' => ['view', 'update', 'test', 'logs'],
        'audit' => ['view'],
        'docs' => ['view'],
    ];

    /**
     * Mapeo de nombres descriptivos para cada acción.
     */
    protected array $actionNames = [
        'view' => 'Ver',
        'create' => 'Crear',
        'edit' => 'Editar',
        'delete' => 'Eliminar',
        'void' => 'Anular',
        'delete_message' => 'Eliminar Mensajes del Chat',
        'validate' => 'Validar / Auditar',
        'lista' => 'Ver Lista',
        'asignar' => 'Asignar',
        'perfil' => 'Ver Perfil',
        'asignaciones' => 'Gestionar Asignaciones',
        'auto_validate' => 'Auto Validar',
        'update' => 'Actualizar',
        'create_from_warehouse' => 'Generar despacho desde Almacén',
        'create_from_point' => 'Generar despacho desde Punto de Distribución',
        'assign_others' => 'Asignar a otros técnicos',
        'installations' => 'Reporte de Instalaciones',
        'distributions' => 'Reporte de Distribuciones',
        'inventory' => 'Reporte de Inventario',
        'authorize' => 'Autorizar',
        'export' => 'Exportar',
        'manage' => 'Gestionar (Admin)',
        'view' => 'Ver',
        'create' => 'Crear',
        'edit' => 'Editar',
        'delete' => 'Eliminar',
        'void' => 'Anular',
        'test' => 'Enviar Prueba',
        'logs' => 'Ver Logs',
        'mass_program' => 'Programación Masiva',
    ];

    /**
     * Mapeo de nombres descriptivos para los módulos.
     */
    protected array $moduleNames = [
        'users' => 'Usuarios',
        'roles' => 'Roles',
        'gps_devices' => 'Dispositivos GPS',
        'gps_batches' => 'Lotes GPS',
        'sim_cards' => 'Tarjetas SIM',
        'materials' => 'Materiales',
        'accessories' => 'Accesorios',
        'inventory' => 'Inventario',
        'distributions' => 'Distribuciones',
        'distribution_points' => 'Puntos de Distribución',
        'clients' => 'Clientes',
        'sales' => 'Ventas',
        'contract_types' => 'Tipos de Contrato',
        'tickets' => 'Tickets',
        'tecnicos' => 'Técnicos',
        'reports' => 'Reportes',
        'installation_documents' => 'Actas de Instalación (Admin)',
        'tecnico_installations' => 'Portal Técnico — Instalaciones',
        'settings' => 'Configuración',
        'whatsapp' => 'WhatsApp Bot',
        'audit' => 'Auditoría',
        'docs' => 'Documentación',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Crear o actualizar Permisos
            $createdPermissionIds = $this->createPermissions();

            // 1.1 Limpiar permisos obsoletos (que no están en la configuración actual)
            Permission::whereNotIn('id', $createdPermissionIds)->delete();

            // 2. Crear Roles
            $adminRole = Role::firstOrCreate(['name' => 'Admin']);
            $supervisorRole = Role::firstOrCreate(['name' => 'Supervisor']);
            $empleadoRole = Role::firstOrCreate(['name' => 'Empleado']);
            $tecnicoRole = Role::firstOrCreate(['name' => 'Técnico']);

            // 3. Obtener todos los permisos generados
            $allPermissions = Permission::all();

            // 4. Asignar todos los permisos al rol Admin
            $adminRole->permissions()->sync($allPermissions->pluck('id'));

            // 5. Asignar permisos al Supervisor
            $supervisorPermissions = $allPermissions->filter(function ($perm) {
                return in_array(Str::afterLast($perm->slug, '.'), ['view', 'validate', 'sync', 'installations', 'export', 'authorize']) ||
                       in_array($perm->module, ['tickets', 'installation_documents', 'tecnico_installations']);
            });
            $supervisorRole->permissions()->sync($supervisorPermissions->pluck('id'));

            // 6. Asignar permisos al Empleado (Solo visualización, excluye portal técnico)
            $empleadoPermissions = $allPermissions->filter(function ($perm) {
                return (Str::afterLast($perm->slug, '.') === 'view' ||
                        $perm->module === 'tickets') &&
                       $perm->module !== 'tecnico_installations';
            });
            $empleadoRole->permissions()->sync($empleadoPermissions->pluck('id'));

            // 7. Asignar permisos al Técnico
            $tecnicoPermissions = $allPermissions->filter(function ($perm) {
                return in_array($perm->slug, [
                    'tecnicos.perfil',
                    'tecnicos.asignaciones',
                    'tickets.view',
                    'distributions.view',
                    'distributions.edit',
                    'distributions.create_from_point',
                    // Portal de Instalaciones del técnico
                    'tecnico_installations.view',
                    'tecnico_installations.create',
                ]);
            });
            $tecnicoRole->permissions()->sync($tecnicoPermissions->pluck('id'));

            // 8. Reconstruir la memoria caché de permisos
            RolePermissionCacheService::rebuildAll();
        });

        $this->command->info('Roles y Permisos creados y asignados exitosamente, caché regenerada.');
    }

    /**
     * Crea o actualiza iterativamente los permisos basados en los módulos y acciones definidos.
     */
    protected function createPermissions(): array
    {
        $ids = [];
        foreach ($this->modulePermissions as $module => $actions) {
            foreach ($actions as $action) {
                $slug = "{$module}.{$action}";

                $moduleName = $this->moduleNames[$module] ?? Str::headline($module);
                $actionName = $this->actionNames[$action] ?? Str::headline($action);

                $name = "{$actionName} {$moduleName}";

                // Evitar redundancia en Reportes (ej. "Reporte de Instalaciones Reportes")
                if ($module === 'reports' && ! in_array($action, ['view', 'export'])) {
                    $name = $actionName;
                }

                // Para installation_documents, "manage" ya incluye el contexto admin
                if ($module === 'installation_documents' && $action === 'manage') {
                    $name = 'Gestionar Actas de Instalación (Admin)';
                }

                $permission = Permission::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => trim($name),
                        'module' => $module,
                    ]
                );

                $ids[] = $permission->id;
            }
        }

        return $ids;
    }
}
