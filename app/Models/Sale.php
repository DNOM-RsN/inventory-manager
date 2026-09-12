<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'user_id',
        'total_amount',
        'status',
        'notes',
        'sale_type',
        'void_reason',
        'voided_at',
        'voided_by',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }

    public function voidedBy()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * @throws \Exception
     */
    public function canBeVoided(): bool
    {
        return ! $this->isVoided()
            && ! $this->commissions()->where('status', 'paid_to_technician')->exists();
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'voided');
    }

    public function scopeVoided($query)
    {
        return $query->where('status', 'voided');
    }

    public function getVehiclePlateAttribute()
    {
        $item = $this->items()->first();
        if ($item && $item->itemable) {
            return $item->itemable->vehicle_plate;
        }

        $contract = $this->client->contracts()->latest()->first();
        if ($contract) {
            if ($contract->gpsDevice) {
                return $contract->gpsDevice->vehicle_plate;
            }
            if ($contract->externalDevice) {
                return $contract->externalDevice->vehicle_plate;
            }
        }

        $payment = $this->client->payments()->latest()->first();
        if ($payment) {
            return $payment->vehicle_plate;
        }

        return 'N/A';
    }
}
