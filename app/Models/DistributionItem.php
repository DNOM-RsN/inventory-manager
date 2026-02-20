<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistributionItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'distribution_id',
        'itemable_id',
        'itemable_type',
        'quantity',
        'returned_to_stock',
    ];

    public function getRemainingAttribute()
    {
        return $this->quantity - $this->dropItems->sum('quantity') - $this->returned_to_stock;
    }

    public function distribution()
    {
        return $this->belongsTo(Distribution::class);
    }

    public function itemable()
    {
        return $this->morphTo();
    }

    public function dropItems()
    {
        return $this->hasMany(DistributionDropItem::class);
    }
}
