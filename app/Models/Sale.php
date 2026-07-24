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
