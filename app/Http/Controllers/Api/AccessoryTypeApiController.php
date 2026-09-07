<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AccessoryType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AccessoryTypeApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AccessoryType::query();

        // ── Búsqueda global ──────────────────────────────────────────
        $search = $request->input('search.value');

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // ── Conteos ──────────────────────────────────────────────────
        $totalRecords = AccessoryType::count();
        $recordsFiltered = $query->count();

        // ── Ordenamiento ─────────────────────────────────────────────
        // Índice 0 = # auto (no ordenable)
        // Índice 1 = Imagen (no ordenable)
        // Índice 2 = Nombre
        // Índice 3 = Descripción
        // Índice 4 = Acciones (no ordenable)
        $sortableColumns = [
            2 => 'name',
            3 => 'description',
        ];

        $orderColumnIndex = (int) $request->input('order.0.column', 2);
        $orderDir = strtolower($request->input('order.0.dir', 'asc'));

        if (! in_array($orderDir, ['asc', 'desc'])) {
            $orderDir = 'asc';
        }

        if (isset($sortableColumns[$orderColumnIndex])) {
            $query->orderBy($sortableColumns[$orderColumnIndex], $orderDir);
        } else {
            // Fallback
            $query->latest();
        }

        // ── Paginación ───────────────────────────────────────────────
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        // Si $length es -1, significa traer todos. Si no, paginamos.
        if ($length > 0) {
            $accessoryTypes = $query->skip($start)->take($length)->get();
        } else {
            $accessoryTypes = $query->get();
        }

        // ── Transformación ───────────────────────────────────────────
        $user = Auth::user();

        $data = $accessoryTypes->map(function (AccessoryType $type) use ($user) {

            // Imagen
            if ($type->image_path) {
                $imgHtml = '<img src="'.asset($type->image_path).'"
                                alt="'.e($type->name).'"
                                class="h-10 w-10 cursor-pointer rounded-lg object-cover transition-transform hover:scale-150 shadow-sm"
                                onclick="Swal.fire({
                                    imageUrl: this.src,
                                    imageAlt: this.alt,
                                    showConfirmButton: false,
                                    background: document.documentElement.classList.contains(\'dark\') ? \'#1f2937\' : \'#fff\'
                                })">';
            } else {
                $imgHtml = '<div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500">
                                <span class="material-symbols-outlined text-xl">image</span>
                            </div>';
            }

            // Info Type
            $nameHtml = '<span class="text-sm font-black text-gray-900 dark:text-white">'.e($type->name).'</span>';

            // Descripción
            $descHtml = '<span class="text-xs font-medium text-gray-500 dark:text-gray-400">'.e(Str::limit($type->description, 60)).'</span>';

            // Acciones
            $actionsHtml = '';
            if ($user->can('accessories.edit') || $user->can('accessories.delete')) {
                $actionsHtml .= '<div class="flex justify-end gap-2">';

                if ($user->can('accessories.edit')) {
                    $actionsHtml .= '<button @click="openEditForm('.e(json_encode($type)).')"
                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-gray-600 shadow-sm transition-all hover:bg-gray-50 hover:border-gray-300 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700">
                                        <span class="material-symbols-outlined !text-sm">edit</span>
                                        Editar
                                    </button>';
                }

                if ($user->can('accessories.delete')) {
                    $actionsHtml .= '<button type="button"
                                        @click="confirmDelete(\''.route('accessory-types.destroy', $type).'\')"
                                        class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-tighter text-red-600 shadow-sm transition-all hover:bg-red-50 hover:border-red-300 dark:bg-gray-800 dark:border-red-900/30 dark:text-red-400 dark:hover:bg-red-900/20">
                                        <span class="material-symbols-outlined !text-sm">delete</span>
                                        Eliminar
                                    </button>';
                }

                $actionsHtml .= '</div>';
            }

            return [
                'id' => $type->id,
                'image_html' => $imgHtml,
                'name_html' => $nameHtml,
                'desc_html' => $descHtml,
                'actions' => $actionsHtml,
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
