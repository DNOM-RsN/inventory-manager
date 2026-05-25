<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class NotificationService
{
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

        return Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->orderByDesc('created_at')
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

        return Notification::where('notifiable_type', get_class($user))
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->count();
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
            $notifiable->notify(new \App\Notifications\WebPushNotification(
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
     * @param  \Illuminate\Support\Collection|array  $users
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
    public function notifyTicketCreated(\App\Models\Ticket $ticket): void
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

        $this->notifyMany($recipients, 'ticket.created', [
            'title' => 'Nuevo ticket creado',
            'action' => 'creó un nuevo ticket:',
            'userName' => $creatorName,
            'project' => $ticket->subject,
            'ticket_id' => $ticket->id,
            'icon' => 'confirmation_number',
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
                    'url' => '/gestion-tickets/'.$ticket->id,
                ]);
            }
        }
    }

    /**
     * Notify relevant users when a ticket is assigned to someone.
     */
    public function notifyTicketAssigned(\App\Models\Ticket $ticket, ?int $previousAssignee = null): void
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
    public function notifyTicketStatusChanged(\App\Models\Ticket $ticket, string $oldStatus): void
    {
        $statusLabels = \App\Models\Ticket::STATUSES;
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
    public function notifyDistributionCreated(\App\Models\Distribution $distribution): void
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
}
