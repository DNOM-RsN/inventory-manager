<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SimCardBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'brand',
        'quantity',
        'received_at',
        'status',
        'summary',
        'raw_data',
    ];

    protected $casts = [
        'received_at' => 'date',
        'summary' => 'json',
    ];

    public function simCards()
    {
        return $this->hasMany(SimCard::class, 'batch_id');
    }

    public function getReceivedCountAttribute()
    {
        return $this->simCards()->where('sim_status', '!=', 'pending_reception')->count();
    }
}
