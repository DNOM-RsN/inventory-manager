<?php

namespace App\Policies;

use App\Models\InventoryAudit;
use App\Models\User;

class InventoryAuditPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('audit.view');
    }

    public function view(User $user, InventoryAudit $audit): bool
    {
        return $user->can('audit.view');
    }

    public function create(User $user): bool
    {
        // Usamos view por ahora ya que es el único permiso base de auditoría existente
        return $user->can('audit.view');
    }

    public function update(User $user, InventoryAudit $audit): bool
    {
        return $user->can('audit.view');
    }

    public function perform(User $user, InventoryAudit $audit): bool
    {
        return $user->can('audit.view');
    }

    public function reconcile(User $user, InventoryAudit $audit): bool
    {
        return $user->can('audit.view');
    }

    public function delete(User $user, InventoryAudit $audit): bool
    {
        return $user->can('audit.view');
    }
}
