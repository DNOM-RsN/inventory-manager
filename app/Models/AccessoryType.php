<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccessoryType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'image_path',
    ];

    public function accessories(): HasMany
    {
        return $this->hasMany(Accessory::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(AccessoryBatch::class);
    }
}
