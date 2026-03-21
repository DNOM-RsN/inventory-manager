<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class UserController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:users.view', only: ['index', 'show']),
            new Middleware('can:users.create', only: ['create', 'store']),
            new Middleware('can:users.edit', only: ['edit', 'update']),
            new Middleware('can:users.delete', only: ['destroy']),
        ];
    }

    public function index()
    {
        $users = User::latest()->paginate(10);
        return view('pages.users.index', compact('users') + ['title' => 'Gestión de Usuarios']);
    }

    public function create()
    {
        $roles = \App\Models\Role::all();
        $distributionPoints = \App\Models\DistributionPoint::all();
        return view('pages.users.create', compact('roles', 'distributionPoints') + ['title' => 'Nuevo Usuario']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        // El cast 'hashed' del modelo User hashea la contraseña automáticamente
        $validated['is_active'] = $request->has('is_active');
        $validated['is_all_locations'] = $request->has('is_all_locations');

        $user = User::create($validated);

        if (!$validated['is_all_locations'] && $request->has('distribution_points')) {
            $user->distributionPoints()->sync($request->input('distribution_points'));
        }

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        $roles = \App\Models\Role::all();
        $distributionPoints = \App\Models\DistributionPoint::all();
        $userPoints = $user->distributionPoints->pluck('id')->toArray();
        return view('pages.users.edit', compact('user', 'roles', 'distributionPoints', 'userPoints') + ['title' => 'Editar Usuario']);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        // El cast 'hashed' del modelo User hashea la contraseña automáticamente
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        if ($user->id !== \Illuminate\Support\Facades\Auth::id()) {
            $validated['is_active'] = $request->has('is_active');
        } else {
            $validated['is_active'] = $user->is_active;
        }
        
        $validated['is_all_locations'] = $request->has('is_all_locations');

        $user->update($validated);

        if (!$validated['is_all_locations']) {
            $user->distributionPoints()->sync($request->input('distribution_points', []));
        } else {
            $user->distributionPoints()->detach(); // If all locations, empty the pivot
        }

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === \Illuminate\Support\Facades\Auth::id()) {
            if (request()->ajax() || request()->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No puedes desactivar tu propia cuenta.'
                ], 403);
            }
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $status = $user->is_active ? 'activado' : 'desactivado';
        $message = "Usuario {$status} correctamente.";

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'is_active' => $user->is_active
            ]);
        }

        return back()->with('success', $message);
    }

    public function destroy(User $user)
    {
        if ($user->id === \Illuminate\Support\Facades\Auth::id()) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        // Evitar eliminar al administrador principal o usuarios con rol Admin
        if ($user->id === 1 || $user->isAdmin()) {
            $user->update(['is_active' => false]);
            return redirect()->route('users.index')->with('success', 'Los administradores no pueden ser eliminados. La cuenta ha sido desactivada.');
        }

        try {
            $user->delete();
            return redirect()->route('users.index')->with('success', 'Usuario eliminado correctamente.');
        } catch (\Illuminate\Database\QueryException $e) {
            // Error 23000: Integrity constraint violation (llaves foráneas)
            if ($e->getCode() === '23000') {
                $user->update(['is_active' => false]);
                return redirect()->route('users.index')->with('warning', 'El usuario tiene registros asociados y no puede ser eliminado. La cuenta ha sido desactivada.');
            }
            throw $e;
        }
    }
}
