<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistributionDropItem extends Model
{
    protected $fillable = [
        'distribution_drop_id',
        'distribution_item_id',
        'quantity',
    ];

    public function drop()
    {
        return $this->belongsTo(DistributionDrop::class, 'distribution_drop_id');
    }

    public function distributionItem()
    {
        return $this->belongsTo(DistributionItem::class, 'distribution_item_id');
    }
}
