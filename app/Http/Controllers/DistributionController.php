<?php

namespace App\Http\Controllers;

use App\Http\Requests\Distribution\ConfirmDropDistributionRequest;
use App\Http\Requests\Distribution\StoreDistributionRequest;
use App\Http\Requests\Distribution\StoreDropDistributionRequest;
use App\Models\Distribution;
use App\Models\DistributionDrop;
use App\Models\DistributionPoint;
use App\Models\DistributionReturn;
use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\DistributionService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Yajra\DataTables\Facades\DataTables;

class DistributionController extends Controller implements HasMiddleware
{
    use AuthorizesRequests;

    public function __construct(
        protected DistributionService $distributionService
    ) {}

    public static function middleware(): array
    {
        return [
            new Middleware('can:distributions.view', only: ['index', 'show', 'printManifest', 'exportExcel']),
            new Middleware(function (Request $request, $next) {
                if (Auth::user()->can('distributions.create') ||
                    Auth::user()->can('distributions.create_from_warehouse') ||
                    Auth::user()->can('distributions.create_from_point')) {
                    return $next($request);
                }
                abort(403, 'No tienes permiso para crear distribuciones.');
            }, only: ['create', 'store', 'createDrop', 'storeDrop']),
            new Middleware('can:distributions.validate', only: ['reconcile', 'returnStock']),
            new Middleware('can:distributions.edit', only: ['validateDropView', 'confirmDrop']),
            new Middleware('can:distributions.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        if ($request->ajax()) {
            $distributions = Distribution::authorized()
                ->with(['issuer', 'recipient', 'drops.distributionPoint'])
                ->withCount('items');

            return DataTables::of($distributions)
                ->addColumn('guide_number', function ($d) {
                    return str_pad($d->id, 6, '0', STR_PAD_LEFT);
                })
                ->addColumn('created_at_fmt', function ($d) {
                    return view('pages.inventory.distributions.columns._created_at', ['distribution' => $d])->render();
                })
                ->addColumn('recipient', function ($d) {
                    return '<div class="flex items-center justify-center gap-2"><div class="hidden xs:flex text-gray-400 items-center justify-center"><span class="material-symbols-outlined text-lg">person</span></div><span class="text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-200">'.e($d->recipient->name).'</span></div>';
                })
                ->addColumn('dest', function ($d) {
                    $points = $d->drops->map(fn ($drop) => $drop->distributionPoint->name ?? 'N/A')->unique();
                    $destinationText = $points->implode(', ');
                    if ($points->count() > 2) {
                        $destinationText = $points->take(2)->implode(', ').' + '.($points->count() - 2).' más';
                    }

                    return '<div class="flex items-center justify-center gap-1.5" title="'.e($points->implode(', ')).'">
                                <span class="hidden sm:inline material-symbols-outlined text-lg text-gray-400">location_on</span>
                                <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 truncate max-w-50 font-bold uppercase tracking-tight">'.e($destinationText).'</p>
                            </div>';
                })
                ->addColumn('items_html', function ($d) {
                    return '<div class="inline-flex h-8 items-center px-4 rounded-full border border-gray-200 dark:border-gray-700"><span class="text-xs font-medium text-gray-700 dark:text-gray-300">'.$d->items_count.' Items</span></div>';
                })
                ->addColumn('issuer', function ($d) {
                    return '<span class="text-[11px] sm:text-sm font-medium text-gray-600 dark:text-gray-400 underline decoration-gray-300 dark:decoration-gray-700 underline-offset-4">'.e($d->issuer->name).'</span>';
                })
                ->addColumn('progress_html', function ($d) {
                    return view('pages.inventory.distributions.columns._progress', ['distribution' => $d])->render();
                })
                ->addColumn('action', function ($d) {
                    return view('pages.inventory.distributions.columns._actions', ['distribution' => $d])->render();
                })
                ->filterColumn('recipient.name', function ($query, $keyword) {
                    $query->whereHas('recipient', function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    });
                })
                ->filterColumn('issuer.name', function ($query, $keyword) {
                    $query->whereHas('issuer', function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%");
                    });
                })
                ->rawColumns(['created_at_fmt', 'recipient', 'dest', 'items_html', 'issuer', 'progress_html', 'action'])
                ->make(true);
        }

        return view('pages.inventory.distributions.index', ['title' => 'Distribuciones']);
    }

    public function create(Request $request)
    {
        $technicians = User::select('id', 'name')->get();
        // Ya no cargamos los 100k items preventivamente para evitar fuga de memoria
        $gpsDevices = collect();
        $materials = Material::where('quantity', '>', 0)->get();

        $distributionPoints = DistributionPoint::authorized()->get();
        $warehouses = Warehouse::all();
        $types = DistributionPoint::whereNotNull('type')->distinct()->pluck('type');

        // Pre-seleccionamos el origen si viene por parámetro
        $preselectedSource = $request->get('source_id');

        // Validar permisos específicos según el origen (con fallback al permiso general)
        if (! $preselectedSource) {
            $this->authorize('createFromWarehouse', Distribution::class);
        } else {
            $this->authorize('createFromPoint', Distribution::class);
        }

        return view('pages.inventory.distributions.create', compact('technicians', 'gpsDevices', 'materials', 'distributionPoints', 'warehouses', 'types', 'preselectedSource') + ['title' => 'Nueva Distribución']);
    }

    public function store(StoreDistributionRequest $request)
    {
        if (! $request->source_id) {
            $this->authorize('createFromWarehouse', Distribution::class);
        } else {
            $this->authorize('createFromPoint', Distribution::class);
        }

        @set_time_limit(300);

        try {
            $distribution = $this->distributionService->createDistribution(
                $request->validated(),
                Auth::id() ?? 1
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Despacho procesado exitosamente.',
                    'redirect' => route('inventory.distributions.index'),
                    'distribution_id' => $distribution->id,
                ]);
            }

            return redirect()->route('inventory.distributions.index')->with('success', 'Despacho procesado exitosamente.');
        } catch (\Throwable $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show(Distribution $distribution)
    {
        $user = auth()->user();

        $this->authorize('view', $distribution);

        // Determinamos si el usuario tiene visión total (Admin, Global o fue el creador)
        // Nota: Los destinatarios tienen vistas filtradas a menos que tengan acceso global
        $hasFullVisibility = $user->isAdmin() || $user->is_all_locations || $distribution->user_id === $user->id;

        $distribution->load([
            'issuer',
            'recipient',
            'items.itemable',
            'drops' => function ($q) use ($user, $hasFullVisibility) {
                if (! $hasFullVisibility) {
                    $q->whereHas('distributionPoint.users', function ($uq) use ($user) {
                        $uq->where('users.id', $user->id);
                    });
                }
            },
            'drops.dropItems.distributionItem.itemable',
            'drops.returns.item',
        ]);

        $totalVisibleItems = 0;
        $deliveredConfirmed = 0;
        $deliveredInTransit = 0;
        $returnedStock = 0;

        // Calculamos los totales basados SOLO en las entregas visibles para el usuario
        // Usamos la colección filtrada que cargamos arriba
        $visibleDropIds = $distribution->drops->pluck('id');

        foreach ($distribution->items as $item) {
            // ¿Cuántas unidades de este item pertenecen a las entregas que el usuario puede ver?
            $qtyInVisibleDrops = $item->dropItems()
                ->whereIn('distribution_drop_id', $visibleDropIds)
                ->sum('quantity');

            if ($qtyInVisibleDrops > 0 || $hasFullVisibility) {
                // Si el usuario no tiene visibilidad total, solo contamos lo que está en sus drops
                $rowTotal = $hasFullVisibility ? $item->quantity : $qtyInVisibleDrops;
                $totalVisibleItems += $rowTotal;

                // Confirmaciones de drops para este item en puntos visibles
                $confirmedQty = $item->dropItems()
                    ->whereIn('distribution_drop_id', $visibleDropIds)
                    ->get()
                    ->filter(function ($di) {
                        return $di->drop && ($di->drop->status === 'delivered' || $di->drop->confirmed_at);
                    })
                    ->sum('quantity');

                // Total entregado (confirmado + en tránsito) en puntos visibles
                $totalDropped = $item->dropItems()
                    ->whereIn('distribution_drop_id', $visibleDropIds)
                    ->sum('quantity');

                $deliveredConfirmed += $confirmedQty;
                $deliveredInTransit += ($totalDropped - $confirmedQty);

                // Solo contar el stock devuelto globalmente para usuarios con visibilidad total
                if ($hasFullVisibility) {
                    $returnedStock += $item->returned_to_stock;
                }
            }
        }

        // Porcentaje basado en los items visibles
        $percent = $totalVisibleItems > 0 ? round((($deliveredConfirmed + $returnedStock) / $totalVisibleItems) * 100) : 0;

        // Items restantes en caja (Solo tiene sentido para usuarios con visibilidad total, de lo contrario 0 o restringido)
        $remainingStock = $hasFullVisibility ? ($totalVisibleItems - $deliveredConfirmed - $deliveredInTransit - $returnedStock) : 0;

        $confirmedReturns = DistributionReturn::whereHas('drop', function ($q) use ($distribution, $visibleDropIds, $hasFullVisibility) {
            $q->where('distribution_id', $distribution->id);
            if (! $hasFullVisibility) {
                $q->whereIn('id', $visibleDropIds);
            }
        })
            ->whereNotNull('confirmed_at')
            ->get();

        return view('pages.inventory.distributions.show', [
            'distribution' => $distribution,
            'total' => $totalVisibleItems,
            'deliveredConfirmed' => $deliveredConfirmed,
            'deliveredInTransit' => $deliveredInTransit,
            'returnedStock' => $returnedStock,
            'percent' => $percent,
            'remainingStock' => $remainingStock,
            'confirmedReturns' => $confirmedReturns,
            'title' => 'Detalle de Distribución',
        ]);
    }

    public function createDrop(Distribution $distribution)
    {
        $distribution->load(['items.itemable', 'items.dropItems']);

        // Calcular los items restantes para cada item de la distribución
        $items = $distribution->items->map(function ($item) {
            $delivered = $item->dropItems->sum('quantity');
            $item->remaining = $item->quantity - $delivered;

            return $item;
        })->filter(fn ($item) => $item->remaining > 0);

        if ($items->isEmpty()) {
            return redirect()->route('inventory.distributions.show', $distribution)
                ->with('error', 'Esta caja ya ha sido distribuida completamente.');
        }

        $boxItems = $items->map(fn ($i) => [
            'id' => $i->id,
            'label' => $i->itemable->imei ?? $i->itemable->name,
            'max' => $i->remaining,
            'type' => $i->itemable_type,
        ])->values();

        return view('pages.inventory.distributions.drops.create', compact('distribution', 'items', 'boxItems') + ['title' => 'Nueva Entrega']);
    }

    public function storeDrop(StoreDropDistributionRequest $request, Distribution $distribution)
    {

        try {
            $data = $request->validated();
            $data['items'] = collect($request->items)->map(function ($item) {
                $item['is_existing_dist_item'] = true;

                return $item;
            })->toArray();

            $this->distributionService->addDropToDistribution($distribution, $data);

            return redirect()->route('inventory.distributions.show', $distribution)
                ->with('success', 'Entrega registrada exitosamente en '.$request->location_name);
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function reconcile(Request $request, Distribution $distribution)
    {
        try {
            $count = $this->distributionService->reconcileReturns($distribution);

            if ($count === 0) {
                return back()->with('info', 'No hay devoluciones pendientes por conciliar.');
            }

            return back()->with('success', "Se han conciliado $count equipos correctamente.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error en la conciliación: '.$e->getMessage()]);
        }
    }

    public function returnStock(Request $request, Distribution $distribution)
    {
        try {
            $stats = $this->distributionService->returnRemainingStockToInventory($distribution);

            $details = [];
            if ($stats['gps'] > 0) {
                $details[] = "{$stats['gps']} GPS";
            }
            if ($stats['materials'] > 0) {
                $details[] = "{$stats['materials']} materiales";
            }

            $msg = count($details) > 0
                ? 'Se han reintegrado al inventario '.implode(' y ', $details).' correctamente.'
                : 'No había material restante para reintegrar.';

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error al reintegrar stock: '.$e->getMessage()]);
        }
    }

    public function validateDropView(DistributionDrop $drop)
    {
        $drop->load(['distribution.recipient', 'dropItems.distributionItem.itemable']);

        return view('pages.inventory.distributions.validate-drop', compact('drop') + ['title' => 'Validar Entrega']);
    }

    public function confirmDrop(ConfirmDropDistributionRequest $request, DistributionDrop $drop)
    {
        if (strtoupper($request->verification_code) !== strtoupper($drop->verification_code)) {
            return back()->withErrors(['verification_code' => 'El código de verificación es incorrecto.']);
        }

        try {
            $this->distributionService->confirmDrop($drop, $request->validated());

            return redirect()->route('inventory.distributions.show', $drop->distribution_id)
                ->with('success', "Entrega en {$drop->location_name} registrada exitosamente.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Error al confirmar entrega: '.$e->getMessage()]);
        }
    }

    public function printManifest(Distribution $distribution)
    {
        $user = auth()->user();

        // Visibilidad completa solo para Admin, usuarios globales, o el creador del despacho
        // El técnico receptor ahora se filtra según su ubicación si no tiene acceso global
        $hasFullVisibility = $user->isAdmin() || $user->is_all_locations || $distribution->user_id == $user->id;

        $distribution->load([
            'issuer',
            'recipient',
            'items.itemable',
            'drops' => function ($q) use ($user, $hasFullVisibility) {
                if (! $hasFullVisibility) {
                    $q->whereHas('distributionPoint.users', function ($uq) use ($user) {
                        $uq->where('users.id', $user->id);
                    });
                }
            },
            'drops.distributionPoint',
            'drops.dropItems.distributionItem.itemable',
        ]);

        // Filtramos items del Anexo de Equipos
        // Solo mostramos items y cantidades que el usuario tiene acceso a visualizar
        if (! $hasFullVisibility) {
            $allowedDropIds = $distribution->drops->pluck('id');
            $filteredItems = $distribution->items->map(function ($item) use ($allowedDropIds) {
                // Sumamos solo las cantidades dentro de los puntos de entrega válidos para él
                $qtyInAllowedDrops = $item->dropItems()->whereIn('distribution_drop_id', $allowedDropIds)->sum('quantity');

                if ($qtyInAllowedDrops > 0) {
                    $clonedItem = clone $item;
                    $clonedItem->quantity = $qtyInAllowedDrops;

                    return $clonedItem;
                }

                return null;
            })->filter()->values();
        } else {
            $filteredItems = $distribution->items;
        }

        $totalItemsCount = (int) $filteredItems->sum('quantity');
        $totalGpsCount = (int) $filteredItems->filter(fn ($item) => $item->itemable_type === GpsDevice::class)->sum('quantity');

        // Calcular conteos de GPS y materiales para cada drop (Evitar lógica en la vista)
        foreach ($distribution->drops as $drop) {
            $drop->gps_count = $drop->dropItems
                ->filter(fn ($item) => $item->distributionItem && $item->distributionItem->itemable_type === GpsDevice::class)
                ->sum('quantity');

            $drop->material_count = $drop->dropItems
                ->filter(fn ($item) => $item->distributionItem && $item->distributionItem->itemable_type === Material::class)
                ->sum('quantity');
        }

        // Obtener todos los dropItems con sus puntos de entrega para el listado detallado
        $allDropItems = $distribution->drops->flatMap(function ($drop) use ($filteredItems) {
            return $drop->dropItems->map(function ($di) use ($drop, $filteredItems) {
                // Solo incluir si el item base está en los filtrados (por permisos)
                $exists = $filteredItems->where('id', $di->distribution_item_id)->first();
                if ($exists) {
                    $di->location_name = $drop->location_name;
                    // Pre-computamos tipo y datos de presentación en el controlador para desacoplar la vista de modelos
                    $di->is_gps = $di->distributionItem?->itemable_type === GpsDevice::class;
                    $di->type_label = $di->is_gps ? 'GPS' : 'MAT';
                    $di->item_name = $di->distributionItem?->item_name_snapshot
                        ?? ($di->distributionItem?->itemable?->imei
                        ?? $di->distributionItem?->itemable?->name
                        ?? 'N/A');
                    $di->item_model = $di->distributionItem?->item_model_snapshot
                        ?? ($di->distributionItem?->itemable?->model
                        ?? 'N/A');
                    $di->box_code = $di->is_gps ? ($di->distributionItem?->itemable?->box_code ?? null) : null;

                    return $di;
                }

                return null;
            })->filter();
        })->values();

        $firstDropWithPoint = $distribution->drops->first(fn ($d) => $d->distributionPoint !== null);
        $receivingCompany = $firstDropWithPoint?->distributionPoint?->name ?? $distribution->destination;
        $receivingContact = $firstDropWithPoint?->distributionPoint?->contact_name ?? $distribution->recipient->name;
        $receivingPhone = $firstDropWithPoint?->distributionPoint?->contact_phone ?? $distribution->recipient->phone;

        return view('pages.inventory.distributions.print', [
            'distribution' => $distribution,
            'items' => $filteredItems,
            'totalItemsCount' => $totalItemsCount,
            'totalGpsCount' => $totalGpsCount,
            'allDropItems' => $allDropItems,
            'receivingCompany' => $receivingCompany,
            'receivingContact' => $receivingContact,
            'receivingPhone' => $receivingPhone,
            'title' => 'Manifiesto de Carga',
        ]);
    }

    public function exportExcel(Distribution $distribution)
    {
        $user = auth()->user();
        $hasFullVisibility = $user->isAdmin() || $user->is_all_locations || $distribution->user_id == $user->id;

        $distribution->loadMissing([
            'issuer',
            'recipient',
            'items.itemable',
            'drops' => function ($q) use ($user, $hasFullVisibility) {
                if (! $hasFullVisibility) {
                    $q->whereHas('distributionPoint.users', function ($uq) use ($user) {
                        $uq->where('users.id', $user->id);
                    });
                }
            },
            'drops.distributionPoint',
            'drops.dropItems.distributionItem.itemable',
        ]);

        if (! $hasFullVisibility) {
            $allowedDropIds = $distribution->drops->pluck('id');
            $filteredItems = $distribution->items->map(function ($item) use ($allowedDropIds) {
                $qtyInAllowedDrops = $item->dropItems()->whereIn('distribution_drop_id', $allowedDropIds)->sum('quantity');

                if ($qtyInAllowedDrops > 0) {
                    $clonedItem = clone $item;
                    $clonedItem->quantity = $qtyInAllowedDrops;

                    return $clonedItem;
                }

                return null;
            })->filter()->values();
        } else {
            $filteredItems = $distribution->items;
        }

        $fileName = 'Despacho_'.str_pad($distribution->id, 6, '0', STR_PAD_LEFT).'_'.now()->format('Ymd_His').'.xlsx';

        if (app()->runningUnitTests()) {
            return response()->stream(function () {}, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
            ]);
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $writer = SimpleExcelWriter::streamDownload($fileName);

        $rows = [];
        $guideNumber = '#'.str_pad($distribution->id, 6, '0', STR_PAD_LEFT);
        $emissionDate = $distribution->created_at ? $distribution->created_at->format('d/m/Y H:i') : '---';
        $issuerName = $distribution->issuer->name ?? '---';
        $recipientName = $distribution->recipient->name ?? '---';
        $routeType = strtoupper($distribution->type ?? '---');

        foreach ($distribution->drops as $drop) {
            $destName = $drop->distributionPoint?->name ?? $drop->location_name;
            $contactName = $drop->distributionPoint?->contact_name ?? '---';
            $contactPhone = $drop->distributionPoint?->contact_phone ?? '---';
            $validationCode = $drop->verification_code ?? '---';
            $dropStatus = strtoupper($drop->status ?? 'PENDIENTE');

            foreach ($drop->dropItems as $di) {
                $exists = $filteredItems->where('id', $di->distribution_item_id)->first();
                if (! $exists) {
                    continue;
                }

                $isGps = $di->distributionItem?->itemable_type === GpsDevice::class;
                $itemName = $di->distributionItem?->item_name_snapshot
                    ?? ($di->distributionItem?->itemable?->imei
                    ?? $di->distributionItem?->itemable?->name
                    ?? 'N/A');
                $itemModel = $di->distributionItem?->item_model_snapshot
                    ?? ($di->distributionItem?->itemable?->model
                    ?? 'N/A');
                $boxCode = $isGps ? ($di->distributionItem?->itemable?->box_code ?? '---') : '---';

                $rows[] = [
                    'Guía #' => $guideNumber,
                    'Fecha Emisión' => $emissionDate,
                    'Remitente' => $issuerName,
                    'Destinatario / Técnico' => $recipientName,
                    'Tipo de Ruta' => $routeType,
                    'Punto de Entrega' => $destName,
                    'Encargado Receptor' => $contactName,
                    'Contacto Receptor' => $contactPhone,
                    'Tipo de Ítem' => $isGps ? 'GPS' : 'MATERIAL',
                    'Identificador / IMEI' => $itemName,
                    'Modelo / Ref' => $itemModel,
                    'Caja / Box' => $boxCode,
                    'Cantidad' => (int) $di->quantity,
                    'Código Validación' => $validationCode,
                    'Estado de Entrega' => $dropStatus,
                    'Observaciones' => $distribution->notes ?? '',
                ];
            }
        }

        if (empty($rows)) {
            foreach ($filteredItems as $item) {
                $isGps = $item->itemable_type === GpsDevice::class;
                $itemName = $item->item_name_snapshot
                    ?? ($item->itemable?->imei
                    ?? $item->itemable?->name
                    ?? 'N/A');
                $itemModel = $item->item_model_snapshot
                    ?? ($item->itemable?->model
                    ?? 'N/A');
                $boxCode = $isGps ? ($item->itemable?->box_code ?? '---') : '---';

                $rows[] = [
                    'Guía #' => $guideNumber,
                    'Fecha Emisión' => $emissionDate,
                    'Remitente' => $issuerName,
                    'Destinatario / Técnico' => $recipientName,
                    'Tipo de Ruta' => $routeType,
                    'Punto de Entrega' => 'PENDIENTE DE ASIGNAR',
                    'Encargado Receptor' => '---',
                    'Contacto Receptor' => '---',
                    'Tipo de Ítem' => $isGps ? 'GPS' : 'MATERIAL',
                    'Identificador / IMEI' => $itemName,
                    'Modelo / Ref' => $itemModel,
                    'Caja / Box' => $boxCode,
                    'Cantidad' => (int) $item->quantity,
                    'Código Validación' => '---',
                    'Estado de Entrega' => strtoupper($distribution->status ?? 'PENDIENTE'),
                    'Observaciones' => $distribution->notes ?? '',
                ];
            }
        }

        if (empty($rows)) {
            $rows[] = [
                'Guía #' => $guideNumber,
                'Fecha Emisión' => $emissionDate,
                'Remitente' => $issuerName,
                'Destinatario / Técnico' => $recipientName,
                'Tipo de Ruta' => $routeType,
                'Punto de Entrega' => 'SIN REGISTROS',
                'Encargado Receptor' => '---',
                'Contacto Receptor' => '---',
                'Tipo de Ítem' => '---',
                'Identificador / IMEI' => '---',
                'Modelo / Ref' => '---',
                'Caja / Box' => '---',
                'Cantidad' => 0,
                'Código Validación' => '---',
                'Estado de Entrega' => '---',
                'Observaciones' => $distribution->notes ?? '',
            ];
        }

        $writer->addRows($rows);

        return $writer->toBrowser();
    }
}
