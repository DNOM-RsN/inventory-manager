<?php

namespace App\Services;

use App\Models\Commission;
use App\Models\Distribution;
use App\Models\InstallationDocument;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\WebPushNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class NotificationService
{
    /**
     * Apply module permissions to the notification query.
     */
    private function applyModulePermissions($query, $user)
    {
        // Administradores ven todo
        if ($user->role && in_array($user->role->name, ['Admin'])) {
            return $query;
        }

        $userModules = $user->role ? $user->role->permissions->pluck('module')->unique()->toArray() : [];

        $query->where(function ($q) use ($userModules, $user) {
            // Notificaciones generales del sistema
            $q->where('type', 'like', 'system.%');

            // Módulo Tickets
            if (in_array('tickets', $userModules)) {
                $q->orWhere('type', 'like', 'ticket.%');
            }

            // Módulo Distribuciones
            if (in_array('distributions', $userModules) || in_array('distribution_points', $userModules)) {
                $q->orWhere('type', 'like', 'distribution.%');
            }

            // Módulo Ventas / CRM o Técnicos (para sus propias comisiones)
            if (in_array('sales', $userModules) || in_array('tecnicos', $userModules)) {
                $q->orWhere('type', 'like', 'sale.%')
                    ->orWhere('type', 'like', 'payment.%');
            }

            // Módulo Actas de Instalación
            if (in_array('installation_documents', $userModules)) {
                $q->orWhere('type', 'like', 'installation.%');
            }

            // Técnicos: ven sus propias notificaciones de autorización
            if (in_array('tecnicos', $userModules)) {
                $q->orWhere('type', 'like', 'installation.monitoring_%');
            }

            // Managers u otros roles pueden ver plan_created
            if ($user->role && $user->role->name === 'Manager') {
                $q->orWhere('type', 'like', 'plan_%');
            }
        });

        return $query;
    }

    /**
     * Get notifications for the authenticated user.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getUserNotifications(int $limit = 10, int $offset = 0)
    {
        $user = Auth::user();

        if (! $user) {
            return collect();
        }

        $query = Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id);

        $query = $this->applyModulePermissions($query, $user);

        return $query->orderByDesc('created_at')
            ->orderByDesc('id')
            ->offset($offset)
            ->limit($limit)
            ->get();
    }

    /**
     * Get unread notifications count for the authenticated user.
     */
    public function getUnreadCount(): int
    {
        $user = Auth::user();

        if (! $user) {
            return 0;
        }

        $query = Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at');

        $query = $this->applyModulePermissions($query, $user);

        return $query->count();
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(string $notificationId): bool
    {
        $notification = Notification::find($notificationId);

        if (! $notification) {
            return false;
        }

        $user = Auth::user();

        if ($notification->notifiable_type !== get_class($user) || $notification->notifiable_id != $user->id) {
            return false;
        }

        $notification->markAsRead();

        return true;
    }

    /**
     * Mark all notifications as read for the authenticated user.
     *
     * @return int Number of notifications marked as read
     */
    public function markAllAsRead(): int
    {
        $user = Auth::user();

        if (! $user) {
            return 0;
        }

        return Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Create a new notification for a specific user.
     * Also fires a native Web Push if the user has an active subscription.
     */
    public function createNotification(User $notifiable, string $type, array $data = []): Notification
    {
        $record = Notification::create([
            'type' => $type,
            'notifiable_type' => get_class($notifiable),
            'notifiable_id' => $notifiable->getKey(),
            'data' => $data,
        ]);

        // Dispatch native browser push (only if user has subscribed)
        if (method_exists($notifiable, 'pushSubscriptions') && $notifiable->pushSubscriptions()->exists()) {
            $notifiable->notify(new WebPushNotification(
                title: $data['title'] ?? 'Nueva notificación',
                body : $data['action'] ?? '',
                url  : $data['url'] ?? '/',
            ));
        }

        return $record;
    }

    /**
     * Send a notification to multiple users.
     *
     * @param  Collection|array  $users
     */
    public function notifyMany($users, string $type, array $data = []): void
    {
        foreach ($users as $user) {
            $this->createNotification($user, $type, $data);
        }
    }

    // ─── Ticket Notifications ────────────────────────────────────────

    /**
     * Notify admins/supervisors when a new ticket is created.
     */
    public function notifyTicketCreated(Ticket $ticket): void
    {
        $recipients = User::where('is_active', true)
            ->whereHas('role', function ($q) {
                $q->where('name', 'Admin')
                    ->orWhereHas('permissions', function ($pq) {
                        $pq->where('slug', 'tickets.edit');
                    });
            })
            ->get();

        $creatorName = $ticket->user?->name ?? 'Un usuario';

        $isRevision = str_starts_with($ticket->subject, 'REVISIÓN');
        $title = $isRevision ? 'Nueva revisión añadida' : 'Nuevo ticket creado';
        $action = $isRevision ? 'se ha añadido una nueva revisión para:' : 'creó un nuevo ticket:';

        $this->notifyMany($recipients, 'ticket.created', [
            'title' => $title,
            'action' => $action,
            'userName' => $creatorName,
            'project' => $ticket->subject,
            'ticket_id' => $ticket->id,
            'icon' => $isRevision ? 'build' : 'confirmation_number',
            'url' => '/gestion-tickets/'.$ticket->id,
        ]);

        // If the ticket is assigned, notify the assigned technician
        if ($ticket->assigned_to) {
            $assignee = User::find($ticket->assigned_to);
            if ($assignee) {
                $this->createNotification($assignee, 'ticket.assigned', [
                    'title' => 'Ticket asignado',
                    'action' => 'te asignó el ticket:',
                    'userName' => $creatorName,
                    'project' => $ticket->subject,
                    'ticket_id' => $ticket->id,
                    'icon' => 'assignment_ind',
                    'url' => '/portal-tecnico/'.$ticket->id,
                ]);
            }
        }
    }

    /**
     * Notify technician when a referral commission is added.
     */
    public function notifyReferralAdded(Commission $commission): void
    {
        $recipient = $commission->user;
        if (! $recipient) {
            return;
        }

        $clientName = $commission->sale->client->name ?? 'Un cliente';

        $this->createNotification($recipient, 'sale.referral', [
            'title' => '¡Se ha añadido un referido!',
            'action' => 'Nueva venta referida por ti:',
            'userName' => $clientName,
            'project' => '- Monto: '.number_format($commission->amount, 2),
            'icon' => 'group_add',
            'url' => '/portal-tecnico/commissions',
        ]);
    }

    /**
     * Notify technician when a commission is paid to their bank account.
     */
    public function notifyCommissionPaid(Commission $commission): void
    {
        $recipient = $commission->user;
        if (! $recipient) {
            return;
        }

        $this->createNotification($recipient, 'payment.confirmed', [
            'title' => '¡Pago confirmado!',
            'action' => 'Se ha confirmado el pago a tu cuenta de banco.',
            'userName' => '',
            'project' => 'Monto: '.number_format($commission->amount, 2),
            'icon' => 'account_balance',
            'url' => '/portal-tecnico/commissions',
        ]);
    }

    /**
     * Notify relevant users when a ticket is assigned to someone.
     */
    public function notifyTicketAssigned(Ticket $ticket, ?int $previousAssignee = null): void
    {
        $assignerName = Auth::user()?->name ?? 'Sistema';

        // Notify the new assignee
        if ($ticket->assigned_to) {
            $assignee = User::find($ticket->assigned_to);
            if ($assignee) {
                $this->createNotification($assignee, 'ticket.assigned', [
                    'title' => 'Ticket asignado',
                    'action' => 'te asignó el ticket:',
                    'userName' => $assignerName,
                    'project' => $ticket->subject,
                    'ticket_id' => $ticket->id,
                    'icon' => 'assignment_ind',
                    'url' => '/gestion-tickets/'.$ticket->id,
                ]);
            }
        }
    }

    /**
     * Notify when a ticket changes status (resolved, closed, reopened).
     */
    public function notifyTicketStatusChanged(Ticket $ticket, string $oldStatus): void
    {
        $statusLabels = Ticket::STATUSES;
        $newLabel = $statusLabels[$ticket->status] ?? $ticket->status;
        $changerName = Auth::user()?->name ?? 'Sistema';

        $recipients = collect();

        // Notify the ticket creator
        if ($ticket->user_id) {
            $creator = User::find($ticket->user_id);
            if ($creator) {
                $recipients->push($creator);
            }
        }

        // Notify the assigned technician
        if ($ticket->assigned_to) {
            $assignee = User::find($ticket->assigned_to);
            if ($assignee && ! $recipients->contains('id', $assignee->id)) {
                $recipients->push($assignee);
            }
        }

        $this->notifyMany($recipients, 'ticket.status_changed', [
            'title' => "Ticket actualizado a: {$newLabel}",
            'action' => "cambió el estado del ticket a {$newLabel}:",
            'userName' => $changerName,
            'project' => $ticket->subject,
            'ticket_id' => $ticket->id,
            'icon' => 'sync',
            'url' => '/gestion-tickets/'.$ticket->id,
        ]);
    }

    // ─── Distribution Notifications ──────────────────────────────────

    /**
     * Notify the recipient when a new distribution is created.
     */
    public function notifyDistributionCreated(Distribution $distribution): void
    {
        $issuerName = $distribution->issuer?->name ?? Auth::user()?->name ?? 'Sistema';

        // Notify the recipient technician
        if ($distribution->recipient_id) {
            $recipient = User::find($distribution->recipient_id);
            if ($recipient) {
                $this->createNotification($recipient, 'distribution.created', [
                    'title' => 'Nueva distribución asignada',
                    'action' => 'te asignó una nueva distribución:',
                    'userName' => $issuerName,
                    'project' => 'Guía #'.str_pad($distribution->id, 6, '0', STR_PAD_LEFT),
                    'distribution_id' => $distribution->id,
                    'icon' => 'local_shipping',
                    'url' => '/inventory/distributions/'.$distribution->id,
                ]);
            }
        }
    }

    // ─── Installation Document Notifications ─────────────────────────

    /**
     * Notify admins/supervisors when a technician requests monitoring authorization.
     */
    public function notifyMonitoringAuthRequest(InstallationDocument $document): void
    {
        $recipients = User::where('is_active', true)
            ->whereHas('role', function ($q) {
                $q->where('name', 'Admin')
                    ->orWhereHas('permissions', function ($pq) {
                        $pq->where('slug', 'installation_documents.authorize');
                    });
            })
            ->get();

        $techName = $document->technical?->name ?? 'Un técnico';
        $plate = $document->document_plate ?? '—';

        $this->notifyMany($recipients, 'installation.monitoring_request', [
            'title' => 'Solicitud de autorización GPS',
            'action' => 'solicita autorización para instalar en:',
            'userName' => $techName,
            'project' => "Placa: {$plate} · IMEI: {$document->document_imei_written}",
            'document_id' => $document->id,
            'icon' => 'gps_fixed',
            'url' => '/installation-documents/'.$document->id,
        ]);
    }

    /**
     * Notify the technician when monitoring authorizes or rejects their request.
     */
    public function notifyMonitoringResult(InstallationDocument $document, bool $authorized): void
    {
        $technician = $document->technical;
        if (! $technician) {
            return;
        }

        $plate = $document->document_plate ?? '—';
        $authorizerName = Auth::user()?->name ?? 'Monitoreo';

        if ($authorized) {
            $this->createNotification($technician, 'installation.monitoring_approved', [
                'title' => '✅ Instalación autorizada',
                'action' => 'ha autorizado la instalación del dispositivo en:',
                'userName' => $authorizerName,
                'project' => "Placa: {$plate}",
                'document_id' => $document->id,
                'icon' => 'verified',
                'url' => '/portal-tecnico/installation',
            ]);
        } else {
            $this->createNotification($technician, 'installation.monitoring_rejected', [
                'title' => '❌ Instalación rechazada',
                'action' => 'rechazó la instalación del dispositivo en:',
                'userName' => $authorizerName,
                'project' => "Placa: {$plate}",
                'document_id' => $document->id,
                'icon' => 'gps_off',
                'url' => '/portal-tecnico/installations',
            ]);
        }
    }
}
