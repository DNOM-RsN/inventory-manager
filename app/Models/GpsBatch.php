<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GpsBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'equipment_model_id',
        'brand',
        'model',
        'quantity',
        'type',
    ];

    public function equipmentModel()
    {
        return $this->belongsTo(EquipmentModel::class, 'equipment_model_id');
    }

    public function devices()
    {
        return $this->hasMany(GpsDevice::class);
    }
}
