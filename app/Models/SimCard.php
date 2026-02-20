<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SimCard extends Model
{
    use HasFactory;

    protected $fillable = [
        'box_no',
        'iccid',
        'sim_status',
        'batch_id',
        'warehouse_id',
    ];

    public function batch()
    {
        return $this->belongsTo(SimCardBatch::class, 'batch_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function gpsDevice()
    {
        return $this->hasOne(GpsDevice::class);
    }
}
