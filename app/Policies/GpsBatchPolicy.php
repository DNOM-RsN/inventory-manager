<?php

namespace App\Policies;

use App\Models\GpsBatch;
use App\Models\User;

class GpsBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('gps_batches.view');
    }

    public function view(User $user, GpsBatch $gpsBatch): bool
    {
        return $user->can('gps_batches.view');
    }

    public function create(User $user): bool
    {
        return $user->can('gps_batches.create');
    }

    public function update(User $user, GpsBatch $gpsBatch): bool
    {
        return $user->can('gps_batches.edit');
    }

    public function delete(User $user, GpsBatch $gpsBatch): bool
    {
        return $user->can('gps_batches.delete');
    }

    public function validate(User $user, GpsBatch $gpsBatch): bool
    {
        return $user->can('gps_devices.validate');
    }

    public function autoValidate(User $user): bool
    {
        return $user->can('gps_batches.auto_validate');
    }
}
