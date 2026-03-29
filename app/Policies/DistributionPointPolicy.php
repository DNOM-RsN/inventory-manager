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
     * Puede ver la lista de puntos (el scope 'authorized' del modelo filtra el resultado).
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Puede ver un punto específico si está asignado a él.
     */
    public function view(User $user, DistributionPoint $distributionPoint): bool
    {
        return $distributionPoint->users->contains($user->id);
    }

    /**
     * Solo admins pueden crear puntos (manejado por before()).
     */
    public function create(User $user): bool
    {
        return false;
    }

    /**
     * Puede editar un punto si está asignado a él.
     */
    public function update(User $user, DistributionPoint $distributionPoint): bool
    {
        return $distributionPoint->users->contains($user->id);
    }

    /**
     * Solo admins pueden eliminar (manejado por before()).
     */
    public function delete(User $user, DistributionPoint $distributionPoint): bool
    {
        return false;
    }

    /**
     * Puede trasladar equipos desde/hacia un punto si está asignado.
     */
    public function transfer(User $user, DistributionPoint $distributionPoint): bool
    {
        return $distributionPoint->users->contains($user->id);
    }
}
