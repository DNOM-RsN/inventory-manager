<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TechnicianAssignmentItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'technician_assignment_id',
        'item_type',
        'item_id',
        'quantity',
        'status',
        'returned_at',
    ];

    protected $casts = [
        'returned_at' => 'datetime',
    ];

    public function assignment()
    {
        return $this->belongsTo(TechnicianAssignment::class, 'technician_assignment_id');
    }

    public function gpsDevice()
    {
        return $this->belongsTo(GpsDevice::class, 'item_id');
    }

    public function simCard()
    {
        return $this->belongsTo(SimCard::class, 'item_id');
    }

    public function material()
    {
        return $this->belongsTo(Material::class, 'item_id');
    }

    /**
     * Resuelve el item dependiendo del tipo.
     */
    public function getItemAttribute()
    {
        return match ($this->item_type) {
            'gps'      => $this->gpsDevice,
            'sim'      => $this->simCard,
            'material' => $this->material,
            default    => null,
        };
    }

    /**
     * Label legible del tipo de ítem.
     */
    public function getItemTypeLabelAttribute(): string
    {
        return match ($this->item_type) {
            'gps'      => 'GPS',
            'sim'      => 'SIM Card',
            'material' => 'Material',
            default    => 'Desconocido',
        };
    }
}
