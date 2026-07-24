<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'client_contract_id',
        'client_name',
        'vehicle_plate',
        'plan_name',
        'validated_by',
        'amount',
        'status',
        'voucher_path',
        'payment_method',
        'invoice_number',
        'invoice_path',
        'notes',
        'period',
        'due_date',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'validated_at' => 'datetime',
        ];
    }

    /** Cliente al que pertenece el pago. */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /** Contrato al que pertenece el pago. */
    public function contract()
    {
        return $this->belongsTo(ClientContract::class, 'client_contract_id');
    }

    /** Admin que validó el pago. */
    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
