<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionReturn extends Model
{
    protected $fillable = [
        'distribution_drop_id',
        'type',
        'item_id',
        'quantity',
        'reason',
        'notes',
        'confirmed_at',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
    ];

    public function drop()
    {
        return $this->belongsTo(DistributionDrop::class, 'distribution_drop_id');
    }

    public function item()
    {
        // Simple relationship since it's Polymorphic-ish (GpsDevice or Material)
        if ($this->type === 'gps') {
            return $this->belongsTo(GpsDevice::class, 'item_id');
        }

        return $this->belongsTo(Material::class, 'item_id');
    }
}
