<?php

namespace App\Services;

use App\Models\Accessory;
use App\Models\ClientContract;
use App\Models\ClientInventory;
use App\Models\Commission;
use App\Models\CrmExternalDevice;
use App\Models\GpsDevice;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\SimCard;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaleVoidService
{
    /**
     * Anula una venta y revierte todos sus efectos secundarios de forma atómica.
     *
     * @throws \Exception Si la venta no puede anularse.
     */
    public function void(Sale $sale, User $voidedBy, string $reason): void
    {
        // 1. Verificar que se puede anular
        if ($sale->voided_at !== null) {
            throw new \Exception('Esta venta ya fue anulada anteriormente.');
        }

        $hasPaidCommissions = Commission::where('sale_id', $sale->id)
            ->where('status', 'paid_to_technician')
            ->exists();

        if ($hasPaidCommissions) {
            throw new \Exception('No se puede anular esta venta porque una o más comisiones ya fueron pagadas al técnico.');
        }

        DB::transaction(function () use ($sale, $voidedBy, $reason) {
            $sale->loadMissing('items');

            // 2. Revertir cada ítem de la venta
            foreach ($sale->items as $item) {
                $basename = class_basename($item->itemable_type);

                match ($basename) {
                    'GpsDevice' => $this->revertGps($item->itemable_id, $sale->client_id),
                    'SimCard' => $this->revertSim($item->itemable_id, $sale->client_id),
                    'Accessory' => $this->revertAccessory($item->itemable_id, $sale->client_id),
                    'CrmExternalDevice' => $this->revertExternalDevice($item->itemable_id, $sale->client_id),
                    default => $this->removeFromClientInventory($item->itemable_type, $item->itemable_id, $sale->client_id),
                };
            }

            // 3. Anular contratos activos asociados a esta venta y cancelar cobros pendientes
            $deviceIds = $sale->items->where('itemable_type', GpsDevice::class)->pluck('itemable_id');
            $externalIds = $sale->items->where('itemable_type', CrmExternalDevice::class)->pluck('itemable_id');

            $contractsToVoid = ClientContract::where('client_id', $sale->client_id)
                ->where(function ($q) use ($deviceIds, $externalIds) {
                    if ($deviceIds->isNotEmpty()) {
                        $q->orWhereIn('gps_device_id', $deviceIds);
                    }
                    if ($externalIds->isNotEmpty()) {
                        $q->orWhereIn('crm_external_device_id', $externalIds);
                    }
                })
                ->whereIn('status', ['active', 'pending'])
                ->get();

            foreach ($contractsToVoid as $c) {
                Payment::where('client_contract_id', $c->id)
                    ->where('status', 'pendiente')
                    ->update([
                        'status' => 'rechazado',
                        'notes' => 'Anulado automáticamente por anulación de venta #'.$sale->id,
                    ]);

                $c->update(['status' => 'voided']);
            }

            // 4. Eliminar comisiones pendientes
            Commission::where('sale_id', $sale->id)
                ->where('status', 'pending')
                ->delete();

            // 5. Marcar la venta como anulada
            $sale->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $voidedBy->id,
                'void_reason' => $reason,
            ]);
        });
    }

    private function revertGps(int $deviceId, int $clientId): void
    {
        $gps = GpsDevice::find($deviceId);
        if ($gps) {
            if ($gps->sim_card_id) {
                $sim = SimCard::find($gps->sim_card_id);
                if ($sim) {
                    $sim->update(['sim_status' => 'stock']);
                    $this->removeFromClientInventory(SimCard::class, $sim->id, $clientId);
                }
            }

            $gps->update([
                'status' => 'stock',
                'vehicle_plate' => null,
                'vehicle_model' => null,
                'sim_card_id' => null,
            ]);
        }

        $this->removeFromClientInventory(GpsDevice::class, $deviceId, $clientId);
    }

    private function revertSim(int $simId, int $clientId): void
    {
        SimCard::where('id', $simId)->update(['sim_status' => 'stock']);
        $this->removeFromClientInventory(SimCard::class, $simId, $clientId);
    }

    private function revertAccessory(int $accessoryId, int $clientId): void
    {
        Accessory::where('id', $accessoryId)->update(['status' => 'available']);
        $this->removeFromClientInventory(Accessory::class, $accessoryId, $clientId);
    }

    private function revertExternalDevice(int $deviceId, int $clientId): void
    {
        CrmExternalDevice::where('id', $deviceId)->update(['status' => 'inactive']);
        $this->removeFromClientInventory(CrmExternalDevice::class, $deviceId, $clientId);
    }

    private function removeFromClientInventory(string $type, int $itemableId, int $clientId): void
    {
        ClientInventory::where('client_id', $clientId)
            ->where('itemable_type', $type)
            ->where('itemable_id', $itemableId)
            ->delete();
    }
}
