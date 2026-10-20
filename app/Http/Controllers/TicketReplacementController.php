<?php

namespace App\Http\Controllers;

use App\Http\Requests\TicketReplacement\RejectTicketReplacementRequest;
use App\Http\Requests\TicketReplacement\StoreTicketReplacementRequest;
use App\Models\GpsDevice;
use App\Models\Ticket;
use App\Models\TicketDeviceReplacement;
use App\Models\TicketMessage;
use App\Services\MediaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TicketReplacementController extends Controller
{
    /**
     * Technician requests GPS replacement on a ticket.
     */
    public function store(StoreTicketReplacementRequest $request, Ticket $ticket)
    {

        $imeiFile = $request->file('imei_photo');
        $imeiExt = $imeiFile->getClientOriginalExtension() ?: 'jpg';
        $imeiPath = app(MediaService::class)->savePublicly(
            $imeiFile,
            'replacements',
            'imei_'.time().'_'.Str::random(6).'.'.$imeiExt
        );

        $iccidPath = null;
        if ($request->hasFile('iccid_photo')) {
            $iccidFile = $request->file('iccid_photo');
            $iccidExt = $iccidFile->getClientOriginalExtension() ?: 'jpg';
            $iccidPath = app(MediaService::class)->savePublicly(
                $iccidFile,
                'replacements',
                'iccid_'.time().'_'.Str::random(6).'.'.$iccidExt
            );
        }

        $oldGps = GpsDevice::where('imei', $request->old_imei)->first();

        TicketDeviceReplacement::create([
            'ticket_id' => $ticket->id,
            'old_gps_id' => $oldGps?->id,
            'old_imei' => $request->old_imei,
            'old_iccid' => $request->old_iccid,
            'reason' => $request->reason,
            'imei_photo_path' => $imeiPath,
            'iccid_photo_path' => $iccidPath,
            'requested_by' => Auth::id(),
        ]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'message' => 'Se ha enviado una solicitud de reemplazo de GPS al monitoreador. IMEI del equipo original: '.$request->old_imei,
            'is_internal' => false,
        ]);

        return back()->with('success', 'Solicitud de reemplazo enviada. Esperando aprobación del monitoreador.');
    }

    /**
     * Admin/Monitor approves the GPS replacement request.
     */
    public function approve(Ticket $ticket)
    {
        // Only Admin or specific roles should approve
        abort_unless(Auth::user()->role?->name === 'Admin', 403, 'No tienes permisos para aprobar reemplazos.');

        $replacement = $ticket->replacement;
        abort_unless($replacement && $replacement->status === 'pending', 400, 'No hay solicitud pendiente.');

        $replacement->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'message' => '✅ Solicitud de reemplazo de GPS Aprobada. El técnico puede proceder con el cambio físico.',
            'is_internal' => false,
        ]);

        if (request()->ajax() || request()->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Reemplazo de GPS aprobado correctamente.',
            ]);
        }

        return back()->with('success', 'Reemplazo de GPS aprobado correctamente.');
    }

    /**
     * Admin/Monitor rejects the GPS replacement request.
     */
    public function reject(RejectTicketReplacementRequest $request, Ticket $ticket)
    {
        $replacement = $ticket->replacement;

        $replacement->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        // If rejected, we might need to revert the protocol step back to diagnostic or let the tech resubmit
        $protocol = $ticket->protocol;
        if ($protocol && $protocol->step_current === 'replacement') {
            // Revert back to diagnostic so they can fix or proceed without replacement
            $protocol->update(['step_current' => 'diagnostic']);

            // Delete the rejected replacement request so they can create a new one if needed,
            // or we keep it for history. Usually better to keep for history but for a simple flow
            // we will just update it. The view handles showing rejected status.
        }

        TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'message' => 'Solicitud de reemplazo de GPS Rechazada. Motivo: '.$request->rejection_reason,
            'is_internal' => false,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Reemplazo de GPS rechazado.',
            ]);
        }

        return back()->with('success', 'Reemplazo de GPS rechazado.');
    }
}
