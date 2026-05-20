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
        'sale_price',
        'cost_price',
        'image_path',
        'description',
        'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'specifications' => 'array',
            'sale_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'is_featured' => 'boolean',
        ];
    }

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

    /**
     * Calcula el margen de utilidad como porcentaje.
     */
    public function getProfitMarginAttribute(): ?float
    {
        if (! $this->cost_price || ! $this->sale_price || $this->cost_price == 0) {
            return null;
        }

        return round((($this->sale_price - $this->cost_price) / $this->cost_price) * 100, 1);
    }
}
