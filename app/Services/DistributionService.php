<?php

namespace App\Services;

use App\Models\Distribution;
use App\Models\DistributionDrop;
use App\Models\DistributionItem;
use App\Models\DistributionPoint;
use App\Models\DistributionReturn;
use App\Models\GpsDevice;
use App\Models\Material;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DistributionService
{
    /**
     * Crea una nueva distribución completa (posiblemente con múltiples paradas/drops).
     */
    public function createDistribution(array $data, int $issuerId): Distribution
    {
        return DB::transaction(function () use ($data, $issuerId) {
            $sourceType = null;
            $sourceId = $data['source_id'] ?? null;

            if ($sourceId && str_contains($sourceId, ':')) {
                [$type, $id] = explode(':', $sourceId);
                $sourceType = "App\Models\\$type";
                $sourceId = $id;
            }

            $isDirect = $data['is_direct'] ?? false;

            $destination = $data['destination'] ?? null;

            if (empty($destination) && ! empty($data['drops']) && is_array($data['drops'])) {
                $pointIds = collect($data['drops'])->pluck('point_id')->filter()->unique();
                if ($pointIds->isNotEmpty()) {
                    $destination = DistributionPoint::whereIn('id', $pointIds)->pluck('name')->join(', ');
                } else {
                    $locationNames = collect($data['drops'])->pluck('location_name')->filter()->unique();
                    if ($locationNames->isNotEmpty()) {
                        $destination = $locationNames->join(', ');
                    }
                }
            }

            if (empty($destination)) {
                $destination = 'Distribución General';
            }

            $distribution = Distribution::create([
                'user_id' => $issuerId,
                'recipient_id' => $data['recipient_id'],
                'destination' => $destination,
                'type' => $data['type'] ?? 'internal',
                'is_direct' => $isDirect,
                'source_id' => $sourceId,
                'source_type' => $sourceType,
                'notes' => $data['notes'] ?? null,
                'status' => $isDirect ? 'distributed' : 'in_transit',
            ]);

            if (isset($data['drops']) && is_array($data['drops'])) {
                foreach ($data['drops'] as $dropData) {
                    $this->addDropToDistribution($distribution, $dropData);
                }
            }

            // Trigger notification
            app(NotificationService::class)->notifyDistributionCreated($distribution);

            // Clear dashboard ranking cache so the newly assigned technician shows up immediately
            Cache::forget('dashboard.top_technicians');

            return $distribution;
        });
    }

    /**
     * Añade un drop (entrega) a una distribución existente.
     */
    public function addDropToDistribution(Distribution $distribution, array $dropData): DistributionDrop
    {
        return DB::transaction(function () use ($distribution, $dropData) {
            $point = DistributionPoint::find($dropData['point_id'] ?? null);
            $locationName = $dropData['location_name'] ?? ($point ? $point->name : 'N/A');

            $verificationCode = strtoupper(Str::random(8));

            $drop = $distribution->drops()->create([
                'distribution_point_id' => $point ? $point->id : null,
                'location_name' => $locationName,
                'notes' => $dropData['notes'] ?? null,
                'verification_code' => $verificationCode,
                'status' => $distribution->is_direct ? 'delivered' : 'pending',
                'confirmed_at' => $distribution->is_direct ? now() : null,
                'returned_gps_count' => $dropData['returned_gps_count'] ?? 0,
            ]);

            if (isset($dropData['items']) && is_array($dropData['items'])) {
                $items = collect($dropData['items']);
                $newGpsIds = $items->filter(fn ($i) => empty($i['is_existing_dist_item']) && (($i['type'] ?? 'gps') === 'gps'))
                    ->pluck('id')->filter()->unique();

                $gpsMap = $newGpsIds->isNotEmpty()
                    ? GpsDevice::whereIn('id', $newGpsIds)->get()->keyBy('id')
                    : collect();

                foreach ($dropData['items'] as $itemData) {
                    // Pasamos el punto de distribución para que GPS quede instalado en entrega directa
                    $itemData['_point_id'] = $point?->id;
                    if (isset($itemData['id']) && $gpsMap->has($itemData['id'])) {
                        $itemData['_gps_model'] = $gpsMap->get($itemData['id']);
                    }
                    $this->addItemToDrop($distribution, $drop, $itemData);
                }
            }

            // Actualizar estado de la distribución si se completó
            $this->refreshDistributionStatus($distribution);

            return $drop;
        });
    }

    /**
     * Procesa un item individual dentro de un drop.
     */
    protected function addItemToDrop(Distribution $distribution, DistributionDrop $drop, array $itemData): void
    {
        $distItem = null;

        // Si el ID es de un DistributionItem existente (caso storeDrop)
        if (isset($itemData['is_existing_dist_item']) && $itemData['is_existing_dist_item']) {
            $distItem = DistributionItem::findOrFail($itemData['id']);
            $this->validateAvailableStockInDistribution($distItem, $itemData['quantity']);
        } else {
            // Si es un item nuevo (caso store inicial)
            $distItem = $this->createDistributionItemFromSource($distribution, $itemData);
        }

        if ($distItem) {
            $dropItem = $drop->dropItems()->create([
                'distribution_item_id' => $distItem->id,
                'quantity' => $itemData['quantity'] ?? 1,
            ]);

            // Si es un GPS y ya está entregado (por ser distribución directa), actualizamos el punto de ubicación
            if ($drop->status === 'delivered' && $distItem->itemable_type === GpsDevice::class) {
                $gps = $itemData['_gps_model'] ?? $distItem->itemable;
                if ($gps) {
                    $gps->update([
                        'distribution_point_id' => $drop->distribution_point_id,
                        'status' => 'distributed',
                    ]);
                }
            }
        }
    }

    /**
     * Crea un DistributionItem vinculándolo con el equipo o material real.
     */
    protected function createDistributionItemFromSource(Distribution $distribution, array $itemData): DistributionItem
    {
        $type = $itemData['type'] ?? 'gps';

        if ($type === 'gps') {
            $gps = $itemData['_gps_model'] ?? GpsDevice::findOrFail($itemData['id']);

            // Lógica de actualización de estado del equipo
            $gps->update([
                'status' => 'distributed',
                'distribution_id' => $distribution->id,
            ]);

            return $distribution->items()->create([
                'itemable_id' => $gps->id,
                'itemable_type' => GpsDevice::class,
                'item_name_snapshot' => $gps->imei,
                'item_model_snapshot' => $gps->model,
                'quantity' => 1,
            ]);
        }

        if ($type === 'material') {
            $material = Material::findOrFail($itemData['id']);

            if ($material->quantity < $itemData['quantity']) {
                throw new \Exception("Stock insuficiente: {$material->name}");
            }

            $material->decrement('quantity', $itemData['quantity']);

            return $distribution->items()->create([
                'itemable_id' => $material->id,
                'itemable_type' => Material::class,
                'item_name_snapshot' => $material->name,
                'quantity' => $itemData['quantity'],
            ]);
        }

        throw new \Exception("Tipo de item no soportado: {$type}");
    }

    /**
     * Valida que lo que se intenta entregar no exceda lo que hay en la "caja" de la distribución.
     */
    protected function validateAvailableStockInDistribution(DistributionItem $distItem, int $requestedQuantity): void
    {
        $delivered = $distItem->dropItems->sum('quantity');
        $remaining = $distItem->quantity - $delivered;

        if ($requestedQuantity > $remaining) {
            $label = $distItem->itemable->imei ?? $distItem->itemable->name;
            throw new \Exception("La cantidad ingresada para {$label} excede el stock disponible en la caja.");
        }
    }

    /**
     * Actualiza el estado de la distribución a 'distributed' si todo ya fue entregado.
     */
    public function refreshDistributionStatus(Distribution $distribution): void
    {
        $distribution->load(['items', 'items.dropItems.drop']);

        $totalItems = $distribution->items->sum('quantity');

        $totalDelivered = $distribution->items->flatMap->dropItems->filter(function ($dropItem) {
            return $dropItem->drop && ($dropItem->drop->status === 'delivered' || $dropItem->drop->confirmed_at !== null);
        })->sum('quantity');

        if ($totalDelivered >= $totalItems && $totalItems > 0) {
            $distribution->update(['status' => 'distributed']);
        }
    }

    /**
     * Concilia devoluciones pendientes.
     */
    public function reconcileReturns(Distribution $distribution): int
    {
        return DB::transaction(function () use ($distribution) {
            $pendingReturns = DistributionReturn::whereHas('drop', function ($q) use ($distribution) {
                $q->where('distribution_id', $distribution->id);
            })->whereNull('confirmed_at')->get();

            $count = $pendingReturns->count();
            foreach ($pendingReturns as $ret) {
                $ret->update(['confirmed_at' => now()]);

                if ($ret->type === 'gps') {
                    $gps = GpsDevice::find($ret->item_id);
                    if ($gps) {
                        $gps->update(['status' => 'pending_check']);
                    }
                }
            }

            $distribution->increment('confirmed_returned_gps_count', $count);

            return $count;
        });
    }

    /**
     * Reintegra al inventario principal los items que sobraron en una distribución.
     */
    public function returnRemainingStockToInventory(Distribution $distribution): array
    {
        return DB::transaction(function () use ($distribution) {
            $items = DistributionItem::where('distribution_id', $distribution->id)
                ->with(['itemable', 'dropItems'])
                ->get();

            $gpsCount = 0;
            $materialCount = 0;

            foreach ($items as $item) {
                // Cálculo: Total en la caja - Entregado - Ya Reintegrado
                $delivered = $item->dropItems->sum('quantity');
                $alreadyReturned = (int) $item->returned_to_stock;
                $remaining = (int) ($item->quantity - $delivered - $alreadyReturned);

                if ($remaining > 0) {
                    $itemable = $item->itemable;

                    if ($itemable instanceof GpsDevice) {
                        $itemable->update(['status' => 'stock', 'distribution_id' => null]);
                        $gpsCount += $remaining;
                        $item->increment('returned_to_stock', $remaining);
                    } elseif ($itemable instanceof Material) {
                        $itemable->increment('quantity', $remaining);
                        $materialCount += $remaining;
                        $item->increment('returned_to_stock', $remaining);
                    }
                }
            }

            // Marcamos la distribución como finalizada/distribuida
            $distribution->update(['status' => 'distributed']);

            return [
                'gps' => $gpsCount,
                'materials' => $materialCount,
            ];
        });
    }

    /**
     * Confirma la entrega física de un drop en el punto de distribución.
     */
    public function confirmDrop(DistributionDrop $drop, array $data): void
    {
        DB::transaction(function () use ($drop, $data) {
            // 1. Marcar como entregado
            $drop->update([
                'status' => 'delivered',
                'confirmed_at' => now(),
            ]);

            // 2. Procesar entrega de equipos GPS
            if (isset($data['delivered_gps'])) {
                // Actualizar punto de distribución en los equipos confirmados
                $deliveredItems = $drop->dropItems()
                    ->whereIn('id', $data['delivered_gps'])
                    ->with('distributionItem.itemable')
                    ->get();

                foreach ($deliveredItems as $di) {
                    if ($di->distributionItem->itemable_type === GpsDevice::class) {
                        $gps = $di->distributionItem->itemable;
                        if ($gps) {
                            $gps->update([
                                'distribution_point_id' => $drop->distribution_point_id,
                                'status' => 'distributed',
                            ]);
                        }
                    }
                }

                $drop->dropItems()
                    ->whereHas('distributionItem', fn ($q) => $q->where('itemable_type', GpsDevice::class))
                    ->whereNotIn('id', $data['delivered_gps'])
                    ->delete();
            } else {
                $drop->dropItems()
                    ->whereHas('distributionItem', fn ($q) => $q->where('itemable_type', GpsDevice::class))
                    ->delete();
            }

            // 3. Procesar las cantidades entregadas de materiales
            if (isset($data['delivered_materials'])) {
                foreach ($data['delivered_materials'] as $dropItemId => $qty) {
                    $item = $drop->dropItems()->find($dropItemId);
                    if ($item) {
                        if ($qty <= 0) {
                            $item->delete();
                        } else {
                            $item->update(['quantity' => $qty]);
                        }
                    }
                }
            }

            // 4. Registrar devoluciones o retornos (ej. GPS recogidos por revisión)
            if (isset($data['returns'])) {
                $gpsReturns = collect($data['returns'])->filter(fn ($r) => ! empty($r['item_id']));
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

                    if ($gps) {
                        $gps->update(['status' => 'pending_check']);
                    }
                }
                $drop->update(['returned_gps_count' => $gpsReturns->count()]);
            }
        });
    }
}
