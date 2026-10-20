<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributionPoint extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'address',
        'contact_name',
        'contact_phone',
    ];

    public function drops()
    {
        return $this->hasMany(DistributionDrop::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function activeGpsDevices()
    {
        return $this->hasMany(GpsDevice::class, 'distribution_point_id')
            ->whereIn('status', ['distributed', 'installed']);
    }

    public function returns()
    {
        return $this->hasManyThrough(DistributionReturn::class, DistributionDrop::class);
    }

    /**
     * Scope a query to only include authorized distribution points for the current user.
     */
    public function scopeAuthorized($query)
    {
        $user = auth()->user();

        // Admins or users with global access see everything
        if (! $user || $user->isAdmin() || $user->is_all_locations) {
            return $query;
        }

        // Restrict to specifically assigned points
        return $query->whereHas('users', function ($q) use ($user) {
            $q->where('users.id', $user->id);
        });
    }

    /**
     * Get computed current inventory for this point
     */
    public function getInventory()
    {
        $activeGpsList = collect();
        $materialCounts = [];

        // Load relations for calculation
        $this->loadMissing(['drops.dropItems.distributionItem.itemable', 'drops.returns']);

        // 0. Pre-load material names for returns to avoid N+1 query problem
        $materialReturnIds = [];
        foreach ($this->drops as $drop) {
            foreach ($drop->returns as $return) {
                if ($return->type === 'material') {
                    $materialReturnIds[] = $return->item_id;
                }
            }
        }
        $materialNames = [];
        if (! empty($materialReturnIds)) {
            $materialNames = Material::whereIn('id', array_unique($materialReturnIds))->pluck('name', 'id')->toArray();
        }

        foreach ($this->drops as $drop) {
            // 1. Process Deliveries
            foreach ($drop->dropItems as $dropItem) {
                $itemable = $dropItem->distributionItem->itemable;

                if ($dropItem->distributionItem->itemable_type === GpsDevice::class) {
                    // Un equipo solo está "activo" en una ubicación si su estado es 'distributed' o 'installed'
                    // Si ya está en 'pending_check', 'damaged' o volvió a 'stock', debe desaparecer de aquí
                    if ($itemable && in_array($itemable->status, ['distributed', 'installed'])) {
                        // Evitar duplicados si se entregó varias veces el mismo equipo (por error o re-asignación)
                        if (! $activeGpsList->contains('id', $itemable->id)) {
                            $activeGpsList->push($itemable);
                        }
                    }
                } elseif ($dropItem->distributionItem->itemable_type === Material::class) {
                    $matName = $itemable ? $itemable->name : 'Material Desconocido';
                    if (! isset($materialCounts[$matName])) {
                        $materialCounts[$matName] = 0;
                    }
                    $materialCounts[$matName] += $dropItem->quantity;
                }
            }

            // 2. Process Returns
            foreach ($drop->returns as $return) {
                if ($return->type === 'gps') {
                    // Si el equipo fue retornado, lo quitamos de la lista activa independientemente de su estado actual
                    $index = $activeGpsList->search(fn ($gps) => $gps && $gps->id == $return->item_id);
                    if ($index !== false) {
                        $activeGpsList->forget($index);
                    }
                } elseif ($return->type === 'material') {
                    $matName = $materialNames[$return->item_id] ?? 'Material Desconocido';
                    if (isset($materialCounts[$matName])) {
                        $materialCounts[$matName] -= $return->quantity;
                        if ($materialCounts[$matName] <= 0) {
                            unset($materialCounts[$matName]);
                        }
                    }
                }
            }
        }

        return [
            'gps' => $activeGpsList->values(),
            'materials' => collect($materialCounts),
        ];
    }
}
