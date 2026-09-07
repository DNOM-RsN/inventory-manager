<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\RolePermissionCacheService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class RoleController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:roles.view', only: ['index', 'show']),
            new Middleware('can:roles.create', only: ['create', 'store']),
            new Middleware('can:roles.edit', only: ['edit', 'update']),
            new Middleware('can:roles.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $roles = Role::withCount('users');

            return DataTables::of($roles)
                ->addColumn('role_html', function ($role) {
                    $color = match ($role->name) {
                        'Admin' => 'purple',
                        'Supervisor' => 'amber',
                        'Técnico' => 'emerald',
                        'Empleado' => 'blue',
                        default => 'gray'
                    };

                    return '<div class="flex items-center gap-3 font-black uppercase tracking-tighter text-gray-900 dark:text-white">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-'.$color.'-50 px-2.5 py-0.5 text-[10px] font-black uppercase text-'.$color.'-700 ring-1 ring-inset ring-'.$color.'-600/20 dark:bg-'.$color.'-500/10 dark:text-'.$color.'-400 dark:ring-'.$color.'-400/20">
                                    <span class="material-symbols-outlined !text-[14px]">'.($role->name === 'Admin' ? 'verified_user' : 'badge').'</span>
                                    '.$role->name.'
                                </span>
                            </div>';
                })
                ->addColumn('users_html', function ($role) {
                    return '<span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[10px] font-black uppercase text-blue-700 ring-1 ring-inset ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-400/20">
                                '.$role->users_count.' Usuarios
                            </span>';
                })
                ->addColumn('created_at_fmt', function ($role) {
                    return format_date($role->created_at, false);
                })
                ->addColumn('actions_html', function ($role) {
                    $html = '<div class="flex items-center justify-end gap-2">';

                    $html .= '<a href="'.route('roles.edit', $role).'" class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-700 shadow-sm transition-all hover:bg-gray-50 hover:border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                <span class="material-symbols-outlined !text-sm">edit</span>
                                Editar
                              </a>';

                    if ($role->name !== 'Admin' && $role->users_count == 0) {
                        $deleteUrl = route('roles.destroy', $role);
                        $html .= '<button type="button" onclick="confirmDeleteRole(\''.$role->id.'\', \''.$role->name.'\', \''.$deleteUrl.'\')" class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                    <span class="material-symbols-outlined !text-sm">delete</span>
                                    Eliminar
                                  </button>';
                    } elseif ($role->name === 'Admin') {
                        $html .= '<div class="inline-flex items-center gap-1 rounded-lg border border-gray-100 bg-gray-50 px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-400 dark:bg-white/5 dark:border-white/5 cursor-not-allowed" title="Sistema Protegido">
                                    <span class="material-symbols-outlined !text-sm">lock</span>
                                    Fijo
                                  </div>';
                    } else {
                        $html .= '<div class="inline-flex items-center gap-1 rounded-lg border border-gray-100 bg-gray-50 px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-400 dark:bg-white/5 dark:border-white/5 cursor-not-allowed" title="Rol en uso ('.$role->users_count.' usuarios)">
                                    <span class="material-symbols-outlined !text-sm">group</span>
                                    En Uso
                                  </div>';
                    }

                    $html .= '</div>';

                    return $html;
                })
                ->rawColumns(['role_html', 'users_html', 'actions_html'])
                ->make(true);
        }

        return view('pages.roles.index', ['title' => 'Gestión de Roles']);
    }

    public function create()
    {
        // Group permissions by module for the UI
        $permissions = Permission::select('id', 'name', 'module')->get()->groupBy('module');

        return view('pages.roles.create', compact('permissions') + ['title' => 'Nuevo Rol']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles'],
            'permissions' => ['array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role = Role::create(['name' => $validated['name']]);

        if (! empty($validated['permissions'])) {
            $role->permissions()->sync($validated['permissions']);
        }

        RolePermissionCacheService::rebuild($role);

        return redirect()->route('roles.index')->with('success', 'Role created successfully.');
    }

    public function edit(Role $role)
    {
        // Prevent editing Admin role name maybe? For now allow all.
        $permissions = Permission::select('id', 'name', 'module')->get()->groupBy('module');
        $rolePermissions = $role->permissions->pluck('id')->toArray();

        return view('pages.roles.edit', compact('role', 'permissions', 'rolePermissions') + ['title' => 'Editar Rol']);
    }

    public function update(Request $request, Role $role)
    {
        if ($role->name === 'Admin' && $request->input('name') !== 'Admin') {
            return back()->with('error', 'Por seguridad, no se permite cambiar el nombre del rol "Admin".');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles')->ignore($role->id)],
            'permissions' => ['array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $role->update(['name' => $validated['name']]);

        // Sync permissions (if empty array, it detaches all)
        // TODO: Remove this log

        Log::info('Syncing permissions for role: '.$role->name, [
            'permissions_count' => count($request->input('permissions', [])),
            'permissions_ids' => $request->input('permissions', []),
        ]);

        $role->permissions()->sync($request->input('permissions', []));

        RolePermissionCacheService::rebuild($role);

        return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        if ($role->users()->count() > 0) {
            return back()->with('error', 'Cannot delete role because it is assigned to users.');
        }

        if ($role->name === 'Admin') {
            return back()->with('error', 'Cannot delete the Super Admin role.');
        }

        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
    }
}
