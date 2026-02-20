<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionDrop extends Model
{
    protected $fillable = [
        'distribution_id',
        'location_name',
        'distribution_point_id',
        'validation_code', // Legacy or duplicate, keeping for now
        'verification_code',
        'status',
        'notes',
        'returned_gps_count',
        'confirmed_at',
    ];

    public function distribution()
    {
        return $this->belongsTo(Distribution::class);
    }

    public function distributionPoint()
    {
        return $this->belongsTo(DistributionPoint::class);
    }

    public function dropItems()
    {
        return $this->hasMany(DistributionDropItem::class);
    }

    public function returns()
    {
        return $this->hasMany(DistributionReturn::class);
    }
}
