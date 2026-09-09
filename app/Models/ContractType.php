<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContractType extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'payment_type',
        'installments_count',
        'billing_period_months',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'price' => 'decimal:2',
            'installments_count' => 'integer',
            'billing_period_months' => 'integer',
        ];
    }

    public function contracts()
    {
        return $this->hasMany(ClientContract::class);
    }
}
