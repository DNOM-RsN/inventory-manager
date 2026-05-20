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

    public function contracts()
    {
        return $this->hasMany(ClientContract::class);
    }
}
