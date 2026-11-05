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
        'subtotal',
        'tax_amount',
        'status',
        'voucher_path',
        'payment_method',
        'invoice_number',
        'invoice_path',
        'invoice_date',
        'notes',
        'period',
        'period_start',
        'period_end',
        'due_date',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'due_date' => 'date',
            'invoice_date' => 'date',
            'period_start' => 'date',
            'period_end' => 'date',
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
