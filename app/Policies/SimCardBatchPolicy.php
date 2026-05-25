<?php

namespace App\Policies;

use App\Models\SimCardBatch;
use App\Models\User;

class SimCardBatchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sim_cards.view');
    }

    public function view(User $user, SimCardBatch $batch): bool
    {
        return $user->can('sim_cards.view');
    }

    public function create(User $user): bool
    {
        return $user->can('sim_cards.create');
    }

    public function update(User $user, SimCardBatch $batch): bool
    {
        return $user->can('sim_cards.edit');
    }

    public function delete(User $user, SimCardBatch $batch): bool
    {
        return $user->can('sim_cards.delete');
    }

    public function validate(User $user, SimCardBatch $batch): bool
    {
        return $user->can('sim_cards.validate');
    }

    public function autoValidate(User $user): bool
    {
        return $user->can('sim_cards.auto_validate');
    }
}
