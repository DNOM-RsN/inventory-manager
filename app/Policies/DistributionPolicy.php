<?php

namespace App\Policies;

use App\Models\Distribution;
use App\Models\User;

class DistributionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('distributions.view');
    }

    public function view(User $user, Distribution $distribution): bool
    {
        if (! $user->can('distributions.view')) {
            return false;
        }

        if ($user->isAdmin() || $user->is_all_locations) {
            return true;
        }

        return $distribution->user_id === $user->id ||
               $distribution->recipient_id === $user->id ||
               $distribution->drops()->whereHas('distributionPoint.users', function ($q) use ($user) {
                   $q->where('users.id', $user->id);
               })->exists();
    }

    public function create(User $user): bool
    {
        return $user->can('distributions.create') ||
               $user->can('distributions.create_from_warehouse') ||
               $user->can('distributions.create_from_point');
    }

    public function createFromWarehouse(User $user): bool
    {
        return $user->can('distributions.create') || $user->can('distributions.create_from_warehouse');
    }

    public function createFromPoint(User $user): bool
    {
        return $user->can('distributions.create') || $user->can('distributions.create_from_point');
    }

    public function update(User $user, Distribution $distribution): bool
    {
        return $user->can('distributions.edit');
    }

    public function delete(User $user, Distribution $distribution): bool
    {
        return $user->can('distributions.delete');
    }

    public function validate(User $user): bool
    {
        return $user->can('distributions.validate');
    }
}
