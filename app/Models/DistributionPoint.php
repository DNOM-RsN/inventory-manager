<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionPoint extends Model
{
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
            $materialNames = \App\Models\Material::whereIn('id', array_unique($materialReturnIds))->pluck('name', 'id')->toArray();
        }

        foreach ($this->drops as $drop) {
            // 1. Process Deliveries
            foreach ($drop->dropItems as $dropItem) {
                $itemable = $dropItem->distributionItem->itemable;

                if ($dropItem->distributionItem->itemable_type === \App\Models\GpsDevice::class) {
                    if ($itemable && ! in_array($itemable->status, ['installed'])) {
                        // Assuming status check might be needed if they were installed?
                        // Actually, logic is just adding them, we subtract returns below.
                        $activeGpsList->push($itemable);
                    }
                } elseif ($dropItem->distributionItem->itemable_type === \App\Models\Material::class) {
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
                    $index = $activeGpsList->search(fn ($gps) => $gps && $gps->id === $return->item_id);
                    if ($index !== false) {
                        $activeGpsList->pull($index);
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
