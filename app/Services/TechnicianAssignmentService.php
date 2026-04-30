<?php

namespace App\Services;

use App\Models\GpsDevice;
use App\Models\SimCard;
use App\Models\TechnicianAssignment;
use App\Models\TechnicianAssignmentItem;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TechnicianAssignmentService
{
    /**
     * Crear una nueva asignación para un técnico.
     */
    public function assign(User $technician, array $data): TechnicianAssignment
    {
        $gpsImeis = $data['gps_imeis'] ?? collect();
        $simIccids = $data['sim_iccids'] ?? collect();
        $materials = collect($data['materials'] ?? []);

        return DB::transaction(function () use ($technician, $data, $gpsImeis, $simIccids, $materials) {
            $assignment = TechnicianAssignment::create([
                'user_id' => $technician->id,
                'assigned_by' => Auth::id(),
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
            ]);

            // GPS
            if (! $gpsImeis->isEmpty()) {
                $gpsDevices = GpsDevice::whereIn('imei', $gpsImeis)->get();
                foreach ($gpsDevices as $gps) {
                    $assignment->items()->create([
                        'item_type' => 'gps',
                        'item_id' => $gps->id,
                        'quantity' => 1,
                        'status' => 'assigned',
                    ]);
                    // Marcar GPS como "en campo"
                    $gps->update(['status' => 'campo']);
                }
            }

            // SIM
            if (! $simIccids->isEmpty()) {
                $simCards = SimCard::whereIn('iccid', $simIccids)->get();
                foreach ($simCards as $sim) {
                    $assignment->items()->create([
                        'item_type' => 'sim',
                        'item_id' => $sim->id,
                        'quantity' => 1,
                        'status' => 'assigned',
                    ]);
                }
            }

            // Materiales
            foreach ($materials as $mat) {
                if (! empty($mat['id'])) {
                    $assignment->items()->create([
                        'item_type' => 'material',
                        'item_id' => $mat['id'],
                        'quantity' => $mat['quantity'] ?? 1,
                        'status' => 'assigned',
                    ]);
                }
            }

            return $assignment;
        });
    }

    /**
     * Devolver un ítem asignado.
     */
    public function returnItem(TechnicianAssignmentItem $item): bool
    {
        return $item->update([
            'status' => 'returned',
            'returned_at' => now(),
        ]);
    }
}
