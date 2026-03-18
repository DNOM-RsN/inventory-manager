<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketDeviceReplacement;
use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class TicketReplacementController extends Controller
{
    /**
     * Technician requests GPS replacement on a ticket.
     */
    public function store(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->assigned_to === Auth::id() || Auth::user()->role?->name === 'Admin', 403);
        abort_if($ticket->replacement()->exists(), 422, 'Ya existe una solicitud de reemplazo para este ticket.');

        $request->validate([
            'old_imei'   => 'required|string|max:20',
            'old_iccid'  => 'nullable|string|max:25',
            'reason'     => 'required|string|max:1000',
            'imei_photo' => 'required|file|mimes:jpg,jpeg,png,webp|max:5120',
            'iccid_photo'=> 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $imeiPath  = $request->file('imei_photo')->store('replacements', 'public');
        $iccidPath = $request->hasFile('iccid_photo')
            ? $request->file('iccid_photo')->store('replacements', 'public')
            : null;

        $oldGps = \App\Models\GpsDevice::where('imei', $request->old_imei)->first();

        TicketDeviceReplacement::create([
            'ticket_id'      => $ticket->id,
            'old_gps_id'     => $oldGps?->id,
            'old_imei'       => $request->old_imei,
            'old_iccid'      => $request->old_iccid,
            'reason'         => $request->reason,
            'imei_photo_path'=> $imeiPath,
            'iccid_photo_path'=> $iccidPath,
            'requested_by'   => Auth::id(),
        ]);

        TicketMessage::create([
            'ticket_id'   => $ticket->id,
            'user_id'     => Auth::id(),
            'message'     => 'Se ha enviado una solicitud de reemplazo de GPS al monitoreador. IMEI del equipo original: ' . $request->old_imei,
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
            'status'      => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        TicketMessage::create([
            'ticket_id'   => $ticket->id,
            'user_id'     => Auth::id(),
            'message'     => '✅ Solicitud de reemplazo de GPS Aprobada. El técnico puede proceder con el cambio físico.',
            'is_internal' => false,
        ]);

        return back()->with('success', 'Reemplazo de GPS aprobado correctamente.');
    }

    /**
     * Admin/Monitor rejects the GPS replacement request.
     */
    public function reject(Request $request, Ticket $ticket)
    {
        abort_unless(Auth::user()->role?->name === 'Admin', 403, 'No tienes permisos para rechazar reemplazos.');

        $replacement = $ticket->replacement;
        abort_unless($replacement && $replacement->status === 'pending', 400, 'No hay solicitud pendiente.');

        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ]);

        $replacement->update([
            'status'           => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'approved_by'      => Auth::id(),
            'approved_at'      => now(),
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
            'ticket_id'   => $ticket->id,
            'user_id'     => Auth::id(),
            'message'     => '❌ Solicitud de reemplazo de GPS Rechazada. Motivo: ' . $request->rejection_reason,
            'is_internal' => false,
        ]);

        return back()->with('success', 'Reemplazo de GPS rechazado.');
    }
}
