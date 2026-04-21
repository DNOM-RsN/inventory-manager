<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with('role');

        // ── Búsqueda global ──────────────────────────────────────────
        $search = $request->input('search.value');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('role', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        // ── Conteos ──────────────────────────────────────────────────
        $totalRecords = User::count();
        $recordsFiltered = $query->count();

        // ── Ordenamiento ─────────────────────────────────────────────
        // Índice 0 = # auto (no ordenable), 1..4 = columnas reales
        $sortableColumns = [
            1 => 'name',
            2 => 'name',   // rol — fallback por nombre
            3 => 'is_active',
            4 => 'created_at',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 1);
        $orderDir = strtolower($request->input('order.0.dir', 'asc'));

        if (! in_array($orderDir, ['asc', 'desc'])) {
            $orderDir = 'asc';
        }

        if (isset($sortableColumns[$orderColumnIndex])) {
            $query->orderBy($sortableColumns[$orderColumnIndex], $orderDir);
        }

        // ── Paginación ───────────────────────────────────────────────
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $users = $query->skip($start)->take($length)->get();

        // ── Transformación ───────────────────────────────────────────
        $currentUser = auth()->id();

        $data = $users->map(function (User $user) use ($currentUser) {
            $avatar = $user->avatar
                ? '<img src="'.asset('storage/'.$user->avatar).'" class="h-10 w-10 rounded-full object-cover border-2 border-brand-100 dark:border-brand-900/30">'
                : '<div class="flex h-10 w-10 items-center justify-center rounded-full bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-400 font-bold text-lg">'.e(mb_substr($user->name, 0, 1)).'</div>';

            $userHtml = '<div class="flex items-center gap-3">
                            <div class="h-10 w-10 shrink-0">'.$avatar.'</div>
                            <div>
                                <div class="text-sm font-black text-gray-900 dark:text-white">'.e($user->name).'</div>
                                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-tighter">'.e($user->email).'</div>
                            </div>
                        </div>';

            $roleBadge = match (true) {
                $user->role && $user->role->name === 'Admin' => '<span class="inline-flex items-center gap-1.5 rounded-full bg-purple-50 px-2.5 py-0.5 text-[10px] font-black uppercase text-purple-700 ring-1 ring-inset ring-purple-600/20 dark:bg-purple-500/10 dark:text-purple-400 dark:ring-purple-400/20">'.e($user->role->name).'</span>',
                $user->role !== null => '<span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-0.5 text-[10px] font-black uppercase text-blue-700 ring-1 ring-inset ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-400 dark:ring-blue-400/20">'.e($user->role->name).'</span>',
                default => '<span class="inline-flex items-center rounded-full bg-gray-50 px-2.5 py-0.5 text-[10px] font-black uppercase text-gray-600 dark:bg-gray-800 dark:text-gray-400">Sin Rol</span>',
            };

            $isDisabled = $user->id === $currentUser ? 'true' : 'false';
            $isChecked = $user->is_active ? 'checked' : '';
            $statusHtml = '
                <div x-data="ajaxToggle('.($user->is_active ? 'true' : 'false').', \''.route('users.toggle', $user).'\')">
                    <label class="flex cursor-pointer select-none items-center">
                        <div class="relative">
                            <input type="checkbox" class="sr-only" '.$isChecked.'
                                x-model="switcherToggle" @change="toggleStatus()" :disabled="loading || '.$isDisabled.'" />
                            <div class="block h-6 w-11 rounded-full transition-colors duration-300 ease-linear"
                                :class="switcherToggle ? \'bg-brand-500\' : \'bg-gray-200 dark:bg-white/10\'"></div>
                            <div :class="switcherToggle ? \'translate-x-full\' : \'translate-x-0\'"
                                class="shadow-theme-sm absolute top-0.5 left-0.5 h-5 w-5 rounded-full bg-white duration-300 ease-linear transition-transform"></div>
                        </div>
                    </label>
                </div>';

            $actionsHtml = '<div class="flex justify-end gap-2">
                                <a href="'.route('users.edit', $user).'"
                                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-700 shadow-sm transition-all hover:bg-gray-50 hover:border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                    <span class="material-symbols-outlined text-sm!">edit</span>
                                    Editar
                                </a>';

            if ($user->id !== $currentUser) {
                $actionsHtml .= '
                                <button type="button"
                                    onclick="confirmDelete('.$user->id.', \''.htmlspecialchars($user->name, ENT_QUOTES).'\', \''.route('users.destroy', $user).'\')"
                                    class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                    <span class="material-symbols-outlined text-sm!">delete</span>
                                    Eliminar
                                </button>';
            }

            $actionsHtml .= '</div>';

            return [
                'id' => $user->id,
                'user_html' => $userHtml,
                'role_html' => $roleBadge,
                'status_html' => $statusHtml,
                'created_at_fmt' => '<span class="text-xs font-black text-gray-400">'.format_date($user->created_at, false).'</span>',
                'actions_html' => $actionsHtml,
            ];
        });

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }
}
