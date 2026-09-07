<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientInventory extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'itemable_id',
        'itemable_type',
        'quantity',
        'status',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function itemable()
    {
        return $this->morphTo();
    }
}
