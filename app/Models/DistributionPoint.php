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
}
