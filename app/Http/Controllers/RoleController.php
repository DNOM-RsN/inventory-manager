<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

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

    public function index()
    {
        $roles = Role::withCount('users')->latest()->paginate(10);

        return view('pages.roles.index', compact('roles') + ['title' => 'Gestión de Roles']);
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

        \App\Services\RolePermissionCacheService::rebuild($role);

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

        \Illuminate\Support\Facades\Log::info('Syncing permissions for role: '.$role->name, [
            'permissions_count' => count($request->input('permissions', [])),
            'permissions_ids' => $request->input('permissions', []),
        ]);

        $role->permissions()->sync($request->input('permissions', []));

        \App\Services\RolePermissionCacheService::rebuild($role);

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
