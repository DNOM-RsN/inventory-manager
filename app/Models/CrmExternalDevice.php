<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmExternalDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'vehicle_plate',
        'vehicle_model',
        'vehicle_alias',
        'gps_imei',
        'sim_iccid',
        'status',
    ];

    /**
     * Cliente al que pertenece el dispositivo externo.
     */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Contratos asociados a este dispositivo externo.
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(ClientContract::class, 'crm_external_device_id');
    }
}
