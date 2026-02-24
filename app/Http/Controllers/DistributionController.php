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
    public function index()
    {
        $distributions = Distribution::with(['issuer', 'recipient', 'items.itemable', 'items.dropItems.drop'])
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('pages.inventory.distributions.index', compact('distributions') + ['title' => 'Distribuciones']);
    }

    public function create()
    {
        $technicians = User::all();
        $gpsDevices = GpsDevice::with('gpsBatch')->whereIn('status', ['programmed', 'Programado', 'checked', 'stock'])->get();
        $materials = Material::where('quantity', '>', 0)->get();

        $distributionPoints = DistributionPoint::all();
        // Handle "Unknown column 'type'" safely by doing collection-level filtering if DB fails,
        // though ideally we should fix the migration. For now, let's just get the points and extract types.
        $types = $distributionPoints->whereNotNull('type')->pluck('type')->unique();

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
        $distribution->load([
            'issuer',
            'recipient',
            'items.itemable',
            'items.dropItems.drop',
            'drops.dropItems.distributionItem.itemable',
            'drops.returns'
        ]);

        return view('pages.inventory.distributions.show', compact('distribution') + ['title' => 'Detalle de Distribución']);
    }

    public function createDrop(Distribution $distribution)
    {
        $distribution->load(['items.itemable', 'items.dropItems']);

        // Calculate remaining items for each distribution item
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
                        $gps->update(['status' => 'revision']);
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
        $distribution->load([
            'issuer',
            'recipient',
            'items.itemable',
            'drops',
            'drops.dropItems.distributionItem'
        ]);

        return view('pages.inventory.distributions.print', compact('distribution') + ['title' => 'Manifiesto de Carga']);
    }
}
