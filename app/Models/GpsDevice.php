<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'distribution_id',
        'distribution_point_id',
        'box_code',
        'programmed_by',
        'programmed_at',
        'vehicle_plate',
        'vehicle_model',
        'vehicle_alias',
        'platform_installed_at',
        'last_sync_at',
    ];

    protected function casts(): array
    {
        return [
            'programmed_at' => 'datetime',
            'platform_installed_at' => 'datetime',
            'last_sync_at' => 'datetime',
        ];
    }

    public function equipmentModel()
    {
        // RETORNA EL MODELO DEL GPS
        return $this->belongsTo(EquipmentModel::class, 'equipment_model_id');
    }

    public function gpsBatch()
    {
        // RETORNA EL LOTE DEL GPS
        return $this->belongsTo(GpsBatch::class, 'gps_batch_id');
    }

    public function warehouse()
    {
        // RETORNA EL ALMACEN DEL GPS
        return $this->belongsTo(Warehouse::class);
    }

    public function distributionPoint(): BelongsTo
    {
        // RETORNA EL PUNTO DE DISTRIBUCIÓN DEL GPS
        return $this->belongsTo(DistributionPoint::class);
    }

    public function simCard()
    {
        // RETORNA LA SIM CARD DEL GPS
        return $this->belongsTo(SimCard::class);
    }

    public function tickets()
    {
        // RETORNA LOS TICKETS DEL GPS
        return $this->morphMany(Ticket::class, 'asset');
    }

    public function programmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'programmed_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(GpsReview::class)->latest();
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(ClientContract::class, 'gps_device_id');
    }
}
