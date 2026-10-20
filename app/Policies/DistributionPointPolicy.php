<?php

namespace App\Policies;

use App\Models\DistributionPoint;
use App\Models\User;

class DistributionPointPolicy
{
    /**
     * Admins y usuarios con acceso global siempre pueden realizar cualquier acción.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin() || $user->is_all_locations) {
            return true;
        }

        return null;
    }

    /**
     * Puede ver la lista de puntos si tiene permiso o está asignado.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('distribution_points.view') || $user->can('distribution_points.edit') || $user->can('distribution_points.delete');
    }

    /**
     * Puede ver un punto específico si tiene permiso y está asignado a él.
     */
    public function view(User $user, DistributionPoint $distributionPoint): bool
    {
        if (! ($user->can('distribution_points.view') || $user->can('distribution_points.edit') || $user->can('distribution_points.delete'))) {
            return false;
        }

        return $distributionPoint->users->contains($user->id);
    }

    /**
     * Puede crear puntos si tiene el permiso.
     */
    public function create(User $user): bool
    {
        return $user->can('distribution_points.create');
    }

    /**
     * Puede editar un punto si tiene el permiso y está asignado a él.
     */
    public function update(User $user, DistributionPoint $distributionPoint): bool
    {
        if (! $user->can('distribution_points.edit')) {
            return false;
        }

        return $distributionPoint->users->contains($user->id);
    }

    /**
     * Puede eliminar si tiene el permiso.
     */
    public function delete(User $user, DistributionPoint $distributionPoint): bool
    {
        return $user->can('distribution_points.delete');
    }

    /**
     * Puede trasladar equipos desde/hacia un punto si está asignado.
     */
    public function transfer(User $user, DistributionPoint $distributionPoint): bool
    {
        return $distributionPoint->users->contains($user->id);
    }
}
