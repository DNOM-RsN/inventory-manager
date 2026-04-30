<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class TicketService
{
    /**
     * Creates a new ticket including initial evidence handling.
     */
    public function createTicket(array $data, ?UploadedFile $evidence = null, ?UploadedFile $imagePathFile = null): Ticket
    {
        $data['user_id'] = Auth::id();
        $data['uuid'] = (string) Str::uuid();
        $data['status'] = 'open';

        $ticket = Ticket::create($data);

        if ($imagePathFile) {
            $imagePath = $imagePathFile->store($ticket->getStoragePath('apertura'), 'public');
            $ticket->update(['image_path' => $imagePath]);
        }

        if ($evidence) {
            $evidencePath = $evidence->store($ticket->getStoragePath('evidencia'), 'public');
            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'message' => 'Adjunto evidencia del reporte original en plataforma.',
                'is_internal' => false,
                'attachment_paths' => [$evidencePath],
                'attachment_descriptions' => ['Evidencia Inicial'],
            ]);
        }

        return $ticket;
    }

    /**
     * Updates a ticket and handles status-transition logic such as closures.
     */
    public function updateTicket(Ticket $ticket, array $data, ?UploadedFile $evidence = null, ?string $closureReason = null): bool
    {
        if ($data['status'] === 'resolved' && $ticket->status !== 'resolved') {
            $data['resolved_at'] = now();
        }

        if ($data['status'] === 'closed' && $ticket->status !== 'closed') {
            $data['closed_at'] = now();

            if ($evidence && $closureReason) {
                $evidencePath = $evidence->store($ticket->getStoragePath('cierre'), 'public');

                TicketMessage::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => Auth::id(),
                    'message' => 'Cierre del ticket por parte de: '.Auth::user()->name.'. Motivo/Solución: '.$closureReason,
                    'is_internal' => false,
                    'attachment_paths' => [$evidencePath],
                    'attachment_descriptions' => ['Evidencia de Cierre'],
                ]);
            }

            // Elimina los mensajes internos para ahorrar espacio al cerrar
            $ticket->messages()->where('is_internal', true)->delete();
        }

        return $ticket->update($data);
    }
}
