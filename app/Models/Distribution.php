<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\DistributionReturn;

class Distribution extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'recipient_id',
        'destination',
        'type',
        'notes',
        'status',
        'confirmed_returned_gps_count',
    ];

    public function getPendingReturnsAttribute()
    {
        return DistributionReturn::whereHas('drop', function ($q) {
            $q->where('distribution_id', $this->id);
        })->whereNull('confirmed_at')->count();
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function recipient()
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }

    public function items()
    {
        return $this->hasMany(DistributionItem::class);
    }

    public function drops()
    {
        return $this->hasMany(DistributionDrop::class);
    }
}
