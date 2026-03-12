<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EquipmentModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'brand_id',
        'name',
        'specifications',
    ];

    protected $casts = [
        'specifications' => 'array',
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function gpsDevices()
    {
        return $this->hasMany(GpsDevice::class);
    }

    public function gpsBatches()
    {
        return $this->hasMany(GpsBatch::class);
    }
}
