<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InstallationLog extends Model
{
    protected $fillable = [
        'imei',
        'vehicle_plate',
        'vehicle_model',
        'vehicle_alias',
        'original_group',
        'unified_group',
        'installed_at',
    ];

    protected function casts(): array
    {
        return [
            'installed_at' => 'datetime',
        ];
    }
}
