<?php

namespace App\Http\Controllers;

use App\Models\DistributionPoint;

use App\Models\Distribution;
use App\Models\DistributionItem;
use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\DistributionDrop;
use App\Models\DistributionReturn;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class DistributionController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:distributions.view', only: ['index', 'show', 'printManifest']),
            new Middleware('can:distributions.create', only: ['create', 'store', 'createDrop', 'storeDrop']),
            new Middleware('can:distributions.validate', only: ['reconcile', 'returnStock']),
            // 'validateDropView' and 'confirmDrop' might be creating/editing depending on flow, let's allow 'distributions.create' or 'distributions.edit'
            new Middleware('can:distributions.edit', only: ['validateDropView', 'confirmDrop']),
        ];
    }
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $distributions = Distribution::authorized()->with(['issuer', 'recipient', 'items.itemable', 'items.dropItems.drop'])
                ->withCount('items');

            return \Yajra\DataTables\Facades\DataTables::of($distributions)
                ->addColumn('created_at_fmt', function ($d) {
                    $date = $d->created_at->format('d/m/Y');
                    $time = $d->created_at->format('H:i');
                    return '<div class="flex items-center justify-center gap-3"><div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400"><span class="material-symbols-outlined text-lg">calendar_month</span></div><span class="text-sm font-medium text-gray-700 dark:text-gray-300">' . $date . ' ' . $time . '</span></div>';
                })
                ->addColumn('recipient', function ($d) {
                    return '<div class="flex items-center justify-center gap-3"><div class="text-gray-400 flex items-center justify-center"><span class="material-symbols-outlined text-lg">person</span></div><span class="text-sm font-bold text-gray-800 dark:text-gray-200">' . htmlspecialchars($d->recipient->name, ENT_QUOTES) . '</span></div>';
                })
                ->addColumn('dest', function ($d) {
                    return '<div class="flex items-center justify-center gap-2"><span class="material-symbols-outlined text-lg text-gray-400">location_on</span><p class="text-sm text-gray-600 dark:text-gray-400">' . htmlspecialchars($d->destination, ENT_QUOTES) . '</p></div>';
                })
                ->addColumn('items_html', function ($d) {
                    return '<div class="inline-flex h-8 items-center px-4 rounded-full border border-gray-200 dark:border-gray-700"><span class="text-xs font-medium text-gray-700 dark:text-gray-300">' . $d->items_count . ' Items</span></div>';
                })
                ->addColumn('issuer', function ($d) {
                    return '<span class="text-sm font-medium text-gray-600 dark:text-gray-400 underline decoration-gray-300 dark:decoration-gray-700 underline-offset-4">' . htmlspecialchars($d->issuer->name, ENT_QUOTES) . '</span>';
                })
                ->addColumn('progress_html', function ($d) {
                    $total = 0;
                    $reconciled = 0;
                    foreach ($d->items as $item) {
                        $total += $item->quantity;
                        $reconciled += $item->returned_to_stock;
                        foreach ($item->dropItems as $di) {
                            if ($di->drop && ($di->drop->status === 'delivered' || $di->drop->confirmed_at)) {
                                $reconciled += $di->quantity;
                            }
                        }
                    }
                    $percent = $total > 0 ? (int)round(($reconciled / $total) * 100) : 0;

                    $html = '<div class="flex flex-col items-center gap-1.5">';
                    if ($percent < 100 && $d->status !== 'distributed') {
                        $html .= '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-amber-500 text-white shadow-sm shadow-amber-200 dark:shadow-none"><span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>En Ruta</span>';
                        $html .= '<div class="flex flex-col items-center"><span class="text-[11px] font-bold text-blue-600 dark:text-blue-400">Progreso: ' . $reconciled . '/' . $total . '</span><div class="w-16 h-1 mt-1 bg-gray-100 rounded-full dark:bg-gray-700 overflow-hidden"><div class="bg-blue-500 h-full transition-all duration-500" style="width: ' . $percent . '%"></div></div></div>';
                    } else {
                        $html .= '<span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-500 text-white shadow-sm shadow-emerald-200 dark:shadow-none"><span class="w-2 h-2 rounded-full bg-white"></span>Completado</span>';
                    }
                    $html .= '</div>';
                    return $html;
                })
                ->addColumn('action', function ($d) {
                    $html = '<div class="flex items-center justify-center gap-2 text-gray-500 dark:text-gray-400">';
                    $html .= '<a href="/inventory/distributions/' . $d->id . '" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-white/3 transition-colors" title="Ver Detalle"><span class="material-symbols-outlined text-xl">visibility</span></a>';
                    $html .= '<a href="/inventory/distributions/' . $d->id . '/print" target="_blank" class="flex h-9 w-9 items-center justify-center rounded-lg hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-white/3 transition-colors" title="Imprimir Guía"><span class="material-symbols-outlined text-xl">print</span></a>';
                    $html .= '</div>';
                    return $html;
                })
                ->rawColumns(['created_at_fmt', 'recipient', 'dest', 'items_html', 'issuer', 'progress_html', 'action'])
                ->make(true);
        }

        return view('pages.inventory.distributions.index', ['title' => 'Distribuciones']);
    }

    public function create()
    {
        $technicians = User::all();
        // Removed eager load of 100k items, memory leak fix
        $gpsDevices = collect();
        $materials = Material::where('quantity', '>', 0)->get();

        $distributionPoints = DistributionPoint::authorized()->get();
        $types = DistributionPoint::whereNotNull('type')->distinct()->pluck('type');

        return view('pages.inventory.distributions.create', compact('technicians', 'gpsDevices', 'materials', 'distributionPoints', 'types') + ['title' => 'Nueva Distribución']);
    }

    public function store(Request $request)
    {
        $request->validate([
            'recipient_id' => 'required|exists:users,id',
            'type' => 'nullable|string',
            'destination' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'drops' => 'nullable|array',
            'drops.*.point_id' => 'required_with:drops|exists:distribution_points,id',
            'drops.*.items' => 'required_with:drops|array|min:1',
        ]);

        try {
            DB::beginTransaction();

            $destination = $request->destination;
            if (!$destination && $request->has('drops')) {
                $type = $request->type ?? 'Distribución';
                $count = count($request->drops);
                $destination = "{$type}: {$count} Puntos (" . now()->format('d/m/Y') . ")";
            }

            $distribution = Distribution::create([
                'user_id' => Auth::id() ?? 1,
                'recipient_id' => $request->recipient_id,
                'destination' => $destination ?? 'Distribución General',
                'type' => $request->type,
                'notes' => $request->notes,
            ]);

            if ($request->has('drops') && is_array($request->drops)) {
                foreach ($request->drops as $dropData) {
                    $point = DistributionPoint::find($dropData['point_id']);

                    // Generate unique verification code
                    $verificationCode = strtoupper(Str::random(8));

                    $drop = $distribution->drops()->create([
                        'distribution_point_id' => $point->id,
                        'location_name' => $point->name,
                        'notes' => $dropData['notes'] ?? null,
                        'verification_code' => $verificationCode,
                        'status' => 'pending' // Default status
                    ]);

                    foreach ($dropData['items'] as $itemData) {
                        $distItem = null;

                        if ($itemData['type'] === 'gps') {
                            $gps = GpsDevice::findOrFail($itemData['id']);
                            $gps->update(['status' => 'distributed']);

                            $distItem = $distribution->items()->create([
                                'itemable_id' => $gps->id,
                                'itemable_type' => GpsDevice::class,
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
                // FALLBACK: Old single-destination logic
                foreach ($request->items as $itemData) {
                    if ($itemData['type'] === 'gps') {
                        $gps = GpsDevice::findOrFail($itemData['id']);
                        $gps->update(['status' => 'distributed']);

                        $distribution->items()->create([
                            'itemable_id' => $gps->id,
                            'itemable_type' => GpsDevice::class,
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

        // Authorization check for the distribution itself
        $isAuthorized = $user->isAdmin() || $user->is_all_locations ||
                        $distribution->user_id === $user->id ||
                        $distribution->recipient_id === $user->id ||
                        $distribution->drops()->whereHas('distributionPoint.users', function($q) use ($user) {
                            $q->where('users.id', $user->id);
                        })->exists();

        if (!$isAuthorized) {
            abort(403, 'No tienes permiso para ver esta distribución.');
        }

        // Determine if user has full visibility (Admin, Global, or Issuer)
        // Note: Recipient is now filtered unless they have global access
        $hasFullVisibility = $user->isAdmin() || $user->is_all_locations || $distribution->user_id === $user->id;

        $distribution->load([
            'issuer',
            'recipient',
            'items.itemable',
            'drops' => function($q) use ($user, $hasFullVisibility) {
                if (!$hasFullVisibility) {
                    $q->whereHas('distributionPoint.users', function($uq) use ($user) {
                        $uq->where('users.id', $user->id);
                    });
                }
            },
            'drops.dropItems.distributionItem.itemable',
            'drops.returns.item'
        ]);

        $totalVisibleItems = 0;
        $deliveredConfirmed = 0;
        $deliveredInTransit = 0;
        $returnedStock = 0;

        // Calculate totals based ONLY on visible drops for the user
        // We use the filtered drops collection loaded above
        $visibleDropIds = $distribution->drops->pluck('id');

        foreach ($distribution->items as $item) {
            // How many of THIS item belong to the drops the user can see?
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

                // Total dropped (confirmed + transit) in visible points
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
            if (!$hasFullVisibility) {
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
            'title' => 'Detalle de Distribución'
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
        })->filter(fn($item) => $item->remaining > 0);

        if ($items->isEmpty()) {
            return redirect()->route('inventory.distributions.show', $distribution)
                ->with('error', 'Esta caja ya ha sido distribuida completamente.');
        }

        $boxItems = $items->map(fn($i) => [
            'id' => $i->id,
            'label' => $i->itemable->imei ?? $i->itemable->name,
            'max' => $i->remaining,
            'type' => $i->itemable_type
        ])->values();

        return view('pages.inventory.distributions.drops.create', compact('distribution', 'items', 'boxItems') + ['title' => 'Nueva Entrega']);
    }

    public function storeDrop(Request $request, Distribution $distribution)
    {
        $request->validate([
            'location_name' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'items' => 'array',
            'items.*.id' => 'required|exists:distribution_items,id',
            'items.*.quantity' => 'required|integer|min:1',
            'returned_gps_count' => 'nullable|integer|min:0',
        ]);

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
                    throw new \Exception("La cantidad ingresada para " . ($distItem->itemable->imei ?? $distItem->itemable->name) . " excede el stock disponible en la caja.");
                }

                $drop->dropItems()->create([
                    'distribution_item_id' => $distItem->id,
                    'quantity' => $itemData['quantity'],
                ]);
            }

            // Check if all items are distributed to auto-update status
            $totalItems = $distribution->items->sum('quantity');
            $totalDelivered = $distribution->load('items.dropItems')->items->flatMap->dropItems->sum('quantity');

            if ($totalDelivered >= $totalItems) {
                $distribution->update(['status' => 'distributed']);
            }

            DB::commit();
            return redirect()->route('inventory.distributions.show', $distribution)
                ->with('success', 'Entrega registrada exitosamente en ' . $request->location_name);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => $e->getMessage()])->withInput();
        }
    }
    public function reconcile(Request $request, Distribution $distribution)
    {
        try {
            DB::beginTransaction();

            // Find all pending returns for this distribution
            $pendingReturns = DistributionReturn::whereHas('drop', function ($q) use ($distribution) {
                $q->where('distribution_id', $distribution->id);
            })->whereNull('confirmed_at')->get();

            if ($pendingReturns->isEmpty()) {
                return back()->with('info', 'No hay devoluciones pendientes por conciliar.');
            }

            $count = $pendingReturns->count();
            foreach ($pendingReturns as $ret) {
                $ret->update(['confirmed_at' => now()]);

                // If it's a GPS, update its status in the main inventory
                if ($ret->type === 'gps') {
                    $gps = GpsDevice::find($ret->item_id);
                    if ($gps) {
                        $gps->update(['status' => 'pending_reception']);
                    }
                }
            }

            // IMPORTANT: Sync with legacy counter used for UI alerting
            $distribution->increment('confirmed_returned_gps_count', $count);

            DB::commit();
            return back()->with('success', "Se han recepcionado y conciliado {$count} equipos GPS correctamente.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al conciliar devoluciones: ' . $e->getMessage()]);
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
                // Calculation: Total - Delivered - Already Returned
                $delivered = $item->dropItems->sum('quantity');
                $alreadyReturned = (int) $item->returned_to_stock;
                $remaining = $item->quantity - $delivered - $alreadyReturned;

                if ($remaining > 0) {
                    $itemable = $item->itemable;

                    if ($itemable instanceof GpsDevice) {
                        $itemable->update(['status' => 'stock']);
                        $gpsCount++;

                        // Also record return to stock in item
                        $item->increment('returned_to_stock', $remaining);
                    } elseif ($itemable instanceof Material) {
                        $itemable->increment('quantity', $remaining);
                        $materialCount += $remaining;

                        $item->increment('returned_to_stock', $remaining);
                    }
                }
            }

            // Mark distribution as completed/distributed if not already
            $distribution->update(['status' => 'distributed']);

            DB::commit();

            $details = [];
            if ($gpsCount > 0) $details[] = "{$gpsCount} GPS";
            if ($materialCount > 0) $details[] = "{$materialCount} materiales";

            $msg = count($details) > 0
                ? "Se han reintegrado al inventario " . implode(" y ", $details) . " correctamente."
                : "No había material restante para reintegrar.";

            return back()->with('success', $msg);
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al reintegrar stock: ' . $e->getMessage()]);
        }
    }
    public function validateDropView(DistributionDrop $drop)
    {
        $drop->load(['distribution.recipient', 'dropItems.distributionItem.itemable']);
        return view('pages.inventory.distributions.validate-drop', compact('drop') + ['title' => 'Validar Entrega']);
    }

    public function confirmDrop(Request $request, DistributionDrop $drop)
    {
        $request->validate([
            'verification_code' => 'required|string',
            'returns' => 'nullable|array',
            'returns.*.type' => 'required|in:gps,material',
            'returns.*.item_id' => 'required',
            'returns.*.quantity' => 'required|integer|min:1',
            'returns.*.reason' => 'required|string|max:255',
        ]);

        if (strtoupper($request->verification_code) !== strtoupper($drop->verification_code)) {
            return back()->withErrors(['verification_code' => 'El código de verificación es incorrecto.']);
        }

        try {
            DB::beginTransaction();

            // 1. Mark drop as delivered
            $drop->update([
                'status' => 'delivered',
                'confirmed_at' => now(),
            ]);

            // 2. Process GPS Delivery
            // User can uncheck a GPS if it wasn't actually delivered.
            // Items NOT in delivered_gps remain "distributed" (with tech) but not "dropped".
            if ($request->has('delivered_gps')) {
                // If we want to strictly track ONLY what was delivered in the drop,
                // we should remove the ones not checked.
                $drop->dropItems()
                    ->whereHas('distributionItem', fn($q) => $q->where('itemable_type', GpsDevice::class))
                    ->whereNotIn('id', $request->delivered_gps)
                    ->delete();
            } else {
                // If NO GPS was checked, we remove all GPS from this drop (staying with technician)
                $drop->dropItems()
                    ->whereHas('distributionItem', fn($q) => $q->where('itemable_type', GpsDevice::class))
                    ->delete();
            }

            // 3. Process Material Delivery Quantities
            if ($request->has('delivered_materials')) {
                foreach ($request->delivered_materials as $dropItemId => $qty) {
                    $item = $drop->dropItems()->find($dropItemId);
                    if ($item) {
                        // If qty is 0, we could remove the dropItem record.
                        if ($qty <= 0) {
                            $item->delete();
                        } else {
                            $item->update(['quantity' => $qty]);
                        }
                    }
                }
            }

            // 4. Track Returns (GPS for revision taken by distributor)
            if ($request->has('returns')) {
                $gpsReturns = collect($request->returns)->filter(fn($r) => !empty($r['item_id']));
                foreach ($gpsReturns as $returnData) {
                    $gps = GpsDevice::where('imei', $returnData['item_id'])
                        ->orWhere('id', $returnData['item_id'])
                        ->first();

                    $drop->returns()->create([
                        'type' => 'gps',
                        'item_id' => $gps ? $gps->id : 1,
                        'quantity' => 1,
                        'reason' => 'revision',
                        'notes' => $gps ? "IMEI: {$gps->imei}" : "ID Desconocido: {$returnData['item_id']}"
                    ]);
                }
                $drop->update(['returned_gps_count' => $gpsReturns->count()]);
            }

            DB::commit();

            return redirect()->route('inventory.distributions.show', $drop->distribution_id)
                ->with('success', "Entrega en {$drop->location_name} registrada exitosamente.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Error al confirmar entrega: ' . $e->getMessage()]);
        }
    }
    public function printManifest(Distribution $distribution)
    {
        $user = auth()->user();

        // Full visibility only for Admin, Global access users, or the original Issuer
        // The recipient (technician) is now subject to location filters if they don't have global access
        $hasFullVisibility = $user->isAdmin() || $user->is_all_locations || $distribution->user_id == $user->id;

        $distribution->load([
            'issuer',
            'recipient',
            'items.itemable',
            'drops' => function($q) use ($user, $hasFullVisibility) {
                if (!$hasFullVisibility) {
                    $q->whereHas('distributionPoint.users', function($uq) use ($user) {
                        $uq->where('users.id', $user->id);
                    });
                }
            },
            'drops.dropItems.distributionItem.itemable'
        ]);

        // Filter items in the annex (Anexo de Equipos)
        // Only show items and quantities that correspond to the drops the user is allowed to see
        if (!$hasFullVisibility) {
            $allowedDropIds = $distribution->drops->pluck('id');
            $filteredItems = $distribution->items->map(function($item) use ($allowedDropIds) {
                // Sum only quantities delivered in the allowed drops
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
                ->filter(fn($item) => $item->distributionItem && $item->distributionItem->itemable_type === GpsDevice::class)
                ->sum('quantity');

            $drop->material_count = $drop->dropItems
                ->filter(fn($item) => $item->distributionItem && $item->distributionItem->itemable_type === Material::class)
                ->sum('quantity');
        }

        // Obtener todos los dropItems con sus puntos de entrega para el listado detallado
        $allDropItems = $distribution->drops->flatMap(function($drop) use ($filteredItems) {
            return $drop->dropItems->map(function($di) use ($drop, $filteredItems) {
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
            'title' => 'Manifiesto de Carga'
        ]);
    }
}
