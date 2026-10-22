<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientContract extends Model
{
    protected $guarded = [];

    protected $casts = [
        'start_date' => 'datetime',
        'next_payment_date' => 'datetime',
        'last_invoiced_at' => 'date',
        'billing_day' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function contractType()
    {
        return $this->belongsTo(ContractType::class);
    }

    public function gpsDevice()
    {
        return $this->belongsTo(GpsDevice::class);
    }

    public function externalDevice()
    {
        return $this->belongsTo(CrmExternalDevice::class, 'crm_external_device_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(ClientStatusHistory::class);
    }
}
