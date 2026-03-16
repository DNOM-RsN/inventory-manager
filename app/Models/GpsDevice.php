<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GpsDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'imei',
        'equipment_model_id',
        'model',
        'brand',
        'sim_card_id',
        'status',
        'status_reason',
        'reviewed_by',
        'gps_batch_id',
        'warehouse_id',
        'box_code',
        'programmed_by',
        'programmed_at'
    ];

    public function equipmentModel()
    {
        return $this->belongsTo(EquipmentModel::class, 'equipment_model_id');
    }

    public function gpsBatch()
    {
        return $this->belongsTo(GpsBatch::class, 'gps_batch_id');
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function simCard()
    {
        return $this->belongsTo(SimCard::class);
    }

    public function tickets()
    {
        return $this->morphMany(Ticket::class, 'asset');
    }

    public function programmer()
    {
        return $this->belongsTo(User::class, 'programmed_by');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
