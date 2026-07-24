<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientStatusHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'client_contract_id',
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

    /** Contrato al que pertenece el historial. */
    public function contract()
    {
        return $this->belongsTo(ClientContract::class, 'client_contract_id');
    }

    /** Usuario que realizó el cambio de estado. */
    public function changer()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
