<?php

namespace App\Services;

use App\Models\GpsDevice;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TicketReplacementService
{
    /**
     * Approves a pending GPS replacement and handles inventory state changes.
     */
    public function approve(Ticket $ticket): void
    {
        $replacement = $ticket->replacement;
        abort_unless($replacement && $replacement->isPending(), 403, 'El reemplazo no existe o no está pendiente.');

        DB::beginTransaction();
        try {
            $replacement->update([
                'status' => 'approved',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
            ]);

            if ($replacement->new_imei) {
                $newGps = GpsDevice::where('imei', $replacement->new_imei)->first();
                if ($newGps) {
                    $replacement->update(['new_gps_id' => $newGps->id]);
                    $newGps->update(['status' => 'campo']);
                }
            }

            if ($replacement->old_gps_id) {
                GpsDevice::find($replacement->old_gps_id)?->update(['status' => 'lost']);
            }

            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'message' => 'Reemplazo de GPS aprobado por '.Auth::user()->name.'.',
                'is_internal' => true,
            ]);

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Rejects a pending GPS replacement with a specified reason.
     */
    public function reject(Ticket $ticket, string $reason): void
    {
        $replacement = $ticket->replacement;
        abort_unless($replacement && $replacement->isPending(), 403, 'El reemplazo no existe o no está pendiente.');

        $replacement->update([
            'status' => 'rejected',
            'approved_by' => Auth::id(),
            'rejection_reason' => $reason,
        ]);
    }
}
