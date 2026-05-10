<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientStatusHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'changed_by',
        'old_status',
        'new_status',
        'notes',
    ];

    /** Cliente al que pertenece el historial. */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /** Usuario que realizó el cambio de estado. */
    public function changer()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
