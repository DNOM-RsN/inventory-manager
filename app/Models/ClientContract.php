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

    public function getTotalPlanAmountAttribute(): float
    {
        $months = (int) ($this->contractType?->billing_period_months ?: 1);
        $planPrice = (float) ($this->contractType?->price ?: 0);
        $amount = (float) $this->amount;

        if ($months > 1) {
            if ($amount < $planPrice || $planPrice <= 0) {
                return $amount * $months;
            }

            return $amount;
        }

        return $amount ?: $planPrice;
    }

    public function getMonthlyAmountAttribute(): float
    {
        $months = (int) ($this->contractType?->billing_period_months ?: 1);
        $total = $this->total_plan_amount;

        return $months > 0 ? ($total / $months) : $total;
    }
}
