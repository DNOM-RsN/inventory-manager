<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MaterialBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'material_id',
        'name',
        'quantity',
        'cost',
        'received_at',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'cost' => 'decimal:2',
        'quantity' => 'integer',
    ];

    public function material()
    {
        return $this->belongsTo(Material::class);
    }
}
