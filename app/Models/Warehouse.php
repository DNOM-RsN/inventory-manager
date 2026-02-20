<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    protected $fillable = ['name', 'location', 'description'];

    public function gpsDevices()
    {
        return $this->hasMany(GpsDevice::class);
    }
}
