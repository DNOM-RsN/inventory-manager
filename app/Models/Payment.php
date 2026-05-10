
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'validated_by',
        'amount',
        'status',
        'voucher_path',
        'period',
        'validated_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'validated_at' => 'datetime',
        ];
    }

    /** Cliente al que pertenece el pago. */
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /** Admin que validó el pago. */
    public function validator()
    {
        return $this->belongsTo(User::class, 'validated_by');
    }
}
