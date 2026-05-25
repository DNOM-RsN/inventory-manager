<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        if (
            $user->isAdmin() ||
            $user->hasPermission('manage_tickets') ||
            $ticket->assigned_to === $user->id ||
            $ticket->user_id === $user->id
        ) {
            return true;
        }

        // Permitir a técnicos ver tickets históricos de la misma placa
        $plate = $ticket->vehicle_plate ?? $ticket->license_plate;
        if (! empty($plate)) {
            return Ticket::where('assigned_to', $user->id)
                ->where(function ($q) use ($plate) {
                    $q->where('vehicle_plate', $plate)
                        ->orWhere('license_plate', $plate);
                })->exists();
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Ticket $ticket): bool
    {
        return false;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Ticket $ticket): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Ticket $ticket): bool
    {
        return false;
    }
}
