<?php

namespace App\Http\Controllers;

use App\Http\Requests\Distribution\ConfirmDropDistributionRequest;
use App\Http\Requests\Distribution\StoreDistributionRequest;
use App\Http\Requests\Distribution\StoreDropDistributionRequest;
use App\Models\Distribution;
use App\Models\DistributionDrop;
use App\Models\DistributionItem;
use App\Models\DistributionPoint;
use App\Models\DistributionReturn;
use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DistributionController extends Controller implements HasMiddleware
{
    use AuthorizesRequests;

    public static function middleware(): array
    {
        return [
            new Middleware('can:distributions.view', only: ['index', 'show', 'printManifest']),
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
            $distributions = Distribution::authorized()->with(['issuer', 'recipient', 'items.itemable', 'items.dropItems.drop'])
                ->withCount('items');

            return \Yajra\DataTables\Facades\DataTables::of($distributions)
                ->addColumn('guide_number', function ($d) {
                    return str_pad($d->id, 6, '0', STR_PAD_LEFT);
                })
                ->addColumn('created_at_fmt', function ($d) {
                    return '<div class="flex items-center justify-center gap-2 sm:gap-3"><div class="hidden sm:flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400"><span class="material-symbols-outlined text-lg">calendar_month</span></div><span class="text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-300">'.format_date($d->created_at).'</span></div>';
                })
                ->addColumn('recipient', function ($d) {
                    return '<div class="flex items-center justify-center gap-2"><div class="hidden xs:flex text-gray-400 items-center justify-center"><span class="material-symbols-outlined text-lg">person</span></div><span class="text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-200">'.htmlspecialchars($d->recipient->name, ENT_QUOTES).'</span></div>';
                })
                ->addColumn('dest', function ($d) {
                    $points = $d->drops->map(fn ($drop) => $drop->distributionPoint->name ?? 'N/A')->unique();
                    $destinationText = $points->implode(', ');
                    if ($points->count() > 2) {
                        $destinationText = $points->take(2)->implode(', ').' + '.($points->count() - 2).' más';
                    }

                    return '<div class="flex items-center justify-center gap-1.5" title="'.htmlspecialchars($points->implode(', '), ENT_QUOTES).'">
                                <span class="hidden sm:inline material-symbols-outlined text-lg text-gray-400">location_on</span>
                                <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 truncate max-w-[200px] font-bold uppercase tracking-tight">'.htmlspecialchars($destinationText, ENT_QUOTES).'</p>
                            </div>';
                })
                ->addColumn('items_html', function ($d) {
                    return '<div class="inline-flex h-8 items-center px-4 rounded-full border border-gray-200 dark:border-gray-700"><span class="text-xs font-medium text-gray-700 dark:text-gray-300">'.$d->items_count.' Items</span></div>';
                })
                ->addColumn('issuer', function ($d) {
                    return '<span class="text-[11px] sm:text-sm font-medium text-gray-600 dark:text-gray-400 underline decoration-gray-300 dark:decoration-gray-700 underline-offset-4">'.htmlspecialchars($d->issuer->name, ENT_QUOTES).'</span>';
                })
                ->addColumn('progress_html', function ($d) {
                    $total = 0;
                    $reconciled = 0;

                    foreach ($d->drops as $drop) {
                        $total++;
                        if ($drop->status === 'delivered' || $drop->status === 'confirmed') {
                            $reconciled++;
                        }
                    }

                    $percentage = $total > 0 ? round(($reconciled / $total) * 100) : 0;
                    $statusColor = $percentage == 100 ? 'emerald' : ($percentage > 0 ? 'amber' : 'gray');
                    $statusText = $percentage == 100 ? 'Entregado' : ($percentage > 0 ? 'En Proceso' : 'Pendiente');

                    $html = '<div class="flex flex-col gap-1.5 min-w-[120px] mx-auto">';
                    $html .= '<div class="flex items-center justify-between px-0.5"><span class="text-[10px] font-bold uppercase tracking-wider text-'.$statusColor.'-600 dark:text-'.$statusColor.'-400">'.$statusText.'</span><span class="text-[10px] font-black text-gray-400">'.$percentage.'%</span></div>';
                    $html .= '<div class="h-1.5 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/5"><div class="h-full rounded-full bg-'.$statusColor.'-500 transition-all duration-500 shadow-[0_0_8px_rgba(var(--color-'.$statusColor.'-500),0.4)]" style="width: '.$percentage.'%"></div></div>';
                    $html .= '</div>';

                    return $html;
                })
                ->addColumn('action', function ($d) {
                    $html = '<div class="flex items-center justify-center gap-2 text-gray-500 dark:text-gray-400">';
                    $html .= '<a href="/inventory/distributions/'.$d->id.'" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-white/3 transition-colors" title="Ver Detalle"><span class="material-symbols-outlined text-xl">visibility</span></a>';
                    $html .= '<a href="/inventory/distributions/'.$d->id.'/print" target="_blank" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-white/3 transition-colors" title="Imprimir Guía"><span class="material-symbols-outlined text-xl">print</span></a>';
                    $html .= '</div>';

                    return $html;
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
        if (Auth::user()->can('distributions.create')) {
            // Permiso concedido globalmente
        } elseif (! $preselectedSource) {
            $this->authorize('distributions.create_from_warehouse');
        } else {
            $this->authorize('distributions.create_from_point');
        }

        return view('pages.inventory.distributions.create', compact('technicians', 'gpsDevices', 'materials', 'distributionPoints', 'warehouses', 'types', 'preselectedSource') + ['title' => 'Nueva Distribución']);
    }

    public function store(StoreDistributionRequest $request)
    {
        // Validar permisos específicos según el origen enviado en el form (con fallback al permiso general)
        if (Auth::user()->can('distributions.create')) {
            // Permiso concedido globalmente
        } elseif (! $request->source_id) {
            $this->authorize('distributions.create_from_warehouse');
        } else {
            $this->authorize('distributions.create_from_point');
        }

        // Procesar origen polimórfico
        $sourceType = null;
        $sourceId = $request->source_id;

        if ($sourceId && str_contains($sourceId, ':')) {
            [$type, $id] = explode(':', $sourceId);
            $sourceType = "App\Models\\$type";
            $sourceId = $id;
        }

        try {
            DB::beginTransaction();

            $distribution = Distribution::create([
                'user_id' => Auth::id() ?? 1,
                'recipient_id' => $request->recipient_id,
                'destination' => $destination ?? 'Distribución General',
                'type' => $request->type,
                'is_direct' => $request->boolean('is_direct', false),
                'source_id' => $sourceId,
                'source_type' => $sourceType,
                'notes' => $request->notes,
                'status' => $request->boolean('is_direct') ? 'distributed' : 'in_transit',
            ]);

            if ($request->has('drops') && is_array($request->drops)) {
                foreach ($request->drops as $dropData) {
                    $point = DistributionPoint::find($dropData['point_id']);

                    // Generamos un código único de verificación
                    $verificationCode = strtoupper(Str::random(8));

                    $drop = $distribution->drops()->create([
                        'distribution_point_id' => $point->id,
                        'location_name' => $point->name,
                        'notes' => $dropData['notes'] ?? null,
                        'verification_code' => $verificationCode,
                        'status' => $distribution->is_direct ? 'delivered' : 'pending',
                        'confirmed_at' => $distribution->is_direct ? now() : null,
                    ]);

                    foreach ($dropData['items'] as $itemData) {
                        $distItem = null;

                        if ($itemData['type'] === 'gps') {
                            $gps = GpsDevice::findOrFail($itemData['id']);

                            // Si es directo, asignamos punto de una vez. Si no, solo marcamos como distribuido.
                            $gps->update([
                                'status' => 'distributed',
                                'distribution_point_id' => $distribution->is_direct ? $point->id : $gps->distribution_point_id,
                                'distribution_id' => $distribution->id,
                            ]);

                            $distItem = $distribution->items()->create([
                                'itemable_id' => $gps->id,
                                'itemable_type' => GpsDevice::class,
                                'item_name_snapshot' => $gps->imei,
                                'item_model_snapshot' => $gps->model,
                                'quantity' => 1,
                            ]);
                        } elseif ($itemData['type'] === 'material') {
                            $material = Material::findOrFail($itemData['id']);
                            if ($material->quantity < $itemData['quantity']) {
                                throw new \Exception("Stock insuficiente: {$material->name}");
                            }
                            $material->decrement('quantity', $itemData['quantity']);

                            $distItem = $distribution->items()->create([
                                'itemable_id' => $material->id,
                                'itemable_type' => Material::class,
                                'item_name_snapshot' => $material->name,
                                'quantity' => $itemData['quantity'],
                            ]);
                        }

                        if ($distItem) {
                            $drop->dropItems()->create([
                                'distribution_item_id' => $distItem->id,
                                'quantity' => $itemData['quantity'] ?? 1,
                            ]);
                        }
                    }
                }
            } elseif ($request->has('items')) {
                // FALLBACK: Lógica anterior de un solo destino
                foreach ($request->items as $itemData) {
                    if ($itemData['type'] === 'gps') {
                        $gps = GpsDevice::findOrFail($itemData['id']);
                        $gps->update(['status' => 'distributed']);

                        $distribution->items()->create([
                            'itemable_id' => $gps->id,
                            'itemable_type' => GpsDevice::class,
                            'item_name_snapshot' => $gps->imei,
                            'item_model_snapshot' => $gps->model,
                            'quantity' => 1,
                        ]);
                    } elseif ($itemData['type'] === 'material') {
                        $material = Material::findOrFail($itemData['id']);
                        if ($material->quantity < $itemData['quantity']) {
                            throw new \Exception("Stock insuficiente: {$material->name}");
                        }
                        $material->decrement('quantity', $itemData['quantity']);

                        $distribution->items()->create([
                            'itemable_id' => $material->id,
                            'itemable_type' => Material::class,
                            'item_name_snapshot' => $material->name,
                            'quantity' => $itemData['quantity'],
                        ]);
                    }
                }
            }

            DB::commit();

            return redirect()->route('inventory.distributions.index')->with('success', 'Despacho procesado exitosamente.');
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }

    public function show(Distribution $distribution)
    {
        $user = auth()->user();

        // Verificación de autorización para ver esta distribución
        $isAuthorized = $user->isAdmin() || $user->is_all_locations ||
                        $distribution->user_id === $user->id ||
                        $distribution->recipient_id === $user->id ||
                        $distribution->drops()->whereHas('distributionPoint.users', function ($q) use ($user) {
                            $q->where('users.id', $user->id);
                        })->exists();

        if (! $isAuthorized) {
            abort(403, 'No tienes permiso para ver esta distribución.');
        }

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

        DB::beginTransaction();
        try {
            $drop = $distribution->drops()->create([
                'location_name' => $request->location_name,
                'notes' => $request->notes,
                'returned_gps_count' => $request->returned_gps_count ?? 0,
            ]);

            foreach ($request->items as $itemData) {
                $distItem = DistributionItem::findOrFail($itemData['id']);

                // Validate quantity
                $delivered = $distItem->dropItems->sum('quantity');
                $remaining = $distItem->quantity - $delivered;

                if ($itemData['quantity'] > $remaining) {
                    throw new \Exception('La cantidad ingresada para '.($distItem->itemable->imei ?? $distItem->itemable->name).' excede el stock disponible en la caja.');
                }

                $drop->dropItems()->create([
                    'distribution_item_id' => $distItem->id,
                    'quantity' => $itemData['quantity'],
                ]);
            }

            // Revisamos si todos los items han sido distribuidos para actualizar el estado automáticamente
            $totalItems = $distribution->items->sum('quantity');
            $totalDelivered = $distribution->load('items.dropItems')->items->flatMap->dropItems->sum('quantity');

            if ($totalDelivered >= $totalItems) {
                $distribution->update(['status' => 'distributed']);
            }

            DB::commit();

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
            DB::beginTransaction();

            // Buscamos todas las devoluciones pendientes de esta distribución
            $pendingReturns = DistributionReturn::whereHas('drop', function ($q) use ($distribution) {
                $q->where('distribution_id', $distribution->id);
            })->whereNull('confirmed_at')->get();

            if ($pendingReturns->isEmpty()) {
                return back()->with('info', 'No hay devoluciones pendientes por conciliar.');
            }

            $count = $pendingReturns->count();
            foreach ($pendingReturns as $ret) {
                $ret->update(['confirmed_at' => now()]);

                // Si es un GPS, actualizamos su estado en el inventario principal
                if ($ret->type === 'gps') {
                    $gps = GpsDevice::find($ret->item_id);
                    if ($gps) {
                        $gps->update(['status' => 'pending_check']);
                    }
                }
            }

            // IMPORTANTE: Sincronizar con el contador antiguo para las alertas de UI
            $distribution->increment('confirmed_returned_gps_count', $count);

            DB::commit();

            return back()->with('success', "Se han recepcionado y conciliado {$count} equipos GPS correctamente.");
        } catch (\Exception $e) {
            DB::rollBack();

            return back()->withErrors(['error' => 'Error al conciliar devoluciones: '.$e->getMessage()]);
        }
    }

    public function returnStock(Request $request, Distribution $distribution)
    {
        try {
            DB::beginTransaction();

            $items = DistributionItem::where('distribution_id', $distribution->id)
                ->with(['itemable', 'dropItems'])
                ->get();

            $gpsCount = 0;
            $materialCount = 0;

            foreach ($items as $item) {
                // Cálculo: Total en la caja - Entregado - Ya Reintegrado
                $delivered = $item->dropItems->sum('quantity');
                $alreadyReturned = (int) $item->returned_to_stock;
                $remaining = $item->quantity - $delivered - $alreadyReturned;

                if ($remaining > 0) {
                    $itemable = $item->itemable;

                    if ($itemable instanceof GpsDevice) {
                        $itemable->update(['status' => 'stock']);
                        $gpsCount++;

                        // Registramos también el reintegro individual en el distrib_item
                        $item->increment('returned_to_stock', $remaining);
                    } elseif ($itemable instanceof Material) {
                        $itemable->increment('quantity', $remaining);
                        $materialCount += $remaining;

                        $item->increment('returned_to_stock', $remaining);
                    }
                }
            }

            // Marcamos la distribución como completada si aún no lo está
            $distribution->update(['status' => 'distributed']);

            DB::commit();

            $details = [];
            if ($gpsCount > 0) {
                $details[] = "{$gpsCount} GPS";
            }
            if ($materialCount > 0) {
                $details[] = "{$materialCount} materiales";
            }

            $msg = count($details) > 0
                ? 'Se han reintegrado al inventario '.implode(' y ', $details).' correctamente.'
                : 'No había material restante para reintegrar.';

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();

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
            DB::beginTransaction();

            // 1. Marcar como entregado
            $drop->update([
                'status' => 'delivered',
                'confirmed_at' => now(),
            ]);

            // 2. Procesar entrega de equipos GPS
            // El usuario puede desmarcar un GPS si finalmente no se entregó.
            // Los equipos NO marcados se mantienen como "distribuidos" (en poder del técnico) pero no "entregados" aquí.
            if ($request->has('delivered_gps')) {
                // Si queremos que el registro cuadre exacto con lo que se entregó en caja,
                // debemos eliminar de este "drop" los que no fueron marcados.
                $drop->dropItems()
                    ->whereHas('distributionItem', fn ($q) => $q->where('itemable_type', GpsDevice::class))
                    ->whereNotIn('id', $request->delivered_gps)
                    ->delete();
            } else {
                // Si NO se marcó ningún GPS, quitamos todos los GPS de esta entrega (se quedan con el técnico)
                $drop->dropItems()
                    ->whereHas('distributionItem', fn ($q) => $q->where('itemable_type', GpsDevice::class))
                    ->delete();
            }

            // 3. Procesar las cantidades entregadas de materiales
            if ($request->has('delivered_materials')) {
                foreach ($request->delivered_materials as $dropItemId => $qty) {
                    $item = $drop->dropItems()->find($dropItemId);
                    if ($item) {
                        // Si la cantidad final es 0, podríamos eliminar este registro.
                        if ($qty <= 0) {
                            $item->delete();
                        } else {
                            $item->update(['quantity' => $qty]);
                        }
                    }
                }
            }

            // 4. Registrar devoluciones o retornos (ej. GPS recogidos por revisión)
            if ($request->has('returns')) {
                $gpsReturns = collect($request->returns)->filter(fn ($r) => ! empty($r['item_id']));
                foreach ($gpsReturns as $returnData) {
                    $gps = GpsDevice::where('imei', $returnData['item_id'])
                        ->orWhere('id', $returnData['item_id'])
                        ->first();

                    $drop->returns()->create([
                        'type' => 'gps',
                        'item_id' => $gps ? $gps->id : 1,
                        'quantity' => 1,
                        'reason' => 'revision',
                        'notes' => $gps ? "IMEI: {$gps->imei}" : "ID Desconocido: {$returnData['item_id']}",
                    ]);

                    // Si el GPS es conocido, lo marcamos como 'pending_check' inmediatamente
                    // para que aparezca en la lista de revisión y no quede en el limbo
                    if ($gps) {
                        $gps->update(['status' => 'pending_check']);
                    }
                }
                $drop->update(['returned_gps_count' => $gpsReturns->count()]);
            }

            DB::commit();

            return redirect()->route('inventory.distributions.show', $drop->distribution_id)
                ->with('success', "Entrega en {$drop->location_name} registrada exitosamente.");
        } catch (\Exception $e) {
            DB::rollBack();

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

                    return $di;
                }

                return null;
            })->filter();
        })->values();

        return view('pages.inventory.distributions.print', [
            'distribution' => $distribution,
            'items' => $filteredItems,
            'allDropItems' => $allDropItems,
            'title' => 'Manifiesto de Carga',
        ]);
    }
}
