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
            $imagePath = app(\App\Services\MediaService::class)->savePublicly(
                $imagePathFile,
                $ticket->getStoragePath('apertura'),
                'apertura_'.date('His').'.'.$imagePathFile->extension()
            );
            $ticket->update(['image_path' => $imagePath]);
        }

        if ($evidence) {
            $evidencePath = app(\App\Services\MediaService::class)->savePublicly(
                $evidence,
                $ticket->getStoragePath('evidencia'),
                'evidencia_inicial_'.date('His').'.'.$evidence->extension()
            );
            TicketMessage::create([
                'ticket_id' => $ticket->id,
                'user_id' => Auth::id(),
                'message' => 'adjunto evidencia sobre el reporte',
                'is_internal' => false,
                'attachment_paths' => [$evidencePath],
                'attachment_descriptions' => ['Evidencia Inicial'],
            ]);
        }

        // Trigger notification
        app(\App\Services\NotificationService::class)->notifyTicketCreated($ticket);

        return $ticket;
    }

    /**
     * Updates a ticket and handles status-transition logic such as closures.
     */
    public function updateTicket(Ticket $ticket, array $data, ?UploadedFile $evidence = null, ?string $closureReason = null): bool
    {
        $oldStatus = $ticket->status;
        $oldAssignee = $ticket->assigned_to;

        if ($data['status'] === 'resolved' && $ticket->status !== 'resolved') {
            $data['resolved_at'] = now();
        }

        if ($data['status'] === 'closed' && $ticket->status !== 'closed') {
            $data['closed_at'] = now();

            if ($evidence && $closureReason) {
                $evidencePath = app(\App\Services\MediaService::class)->savePublicly(
                    $evidence,
                    $ticket->getStoragePath('cierre'),
                    'evidencia_cierre_'.date('His').'.'.$evidence->extension()
                );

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

        $updated = $ticket->update($data);

        if ($updated) {
            $notificationService = app(\App\Services\NotificationService::class);

            if (isset($data['assigned_to']) && $data['assigned_to'] !== $oldAssignee) {
                $notificationService->notifyTicketAssigned($ticket, $oldAssignee);
            }

            if (isset($data['status']) && $data['status'] !== $oldStatus) {
                $notificationService->notifyTicketStatusChanged($ticket, $oldStatus);
            }
        }

        return $updated;
    }
}
