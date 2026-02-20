<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MaterialBatch extends Model
{
    protected $fillable = [
        'material_id',
        'name',
        'quantity',
        'cost',
        'received_at',
    ];

    protected $casts = [
        'received_at' => 'date',
        'cost' => 'decimal:2',
    ];

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}
