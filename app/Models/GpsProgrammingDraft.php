<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GpsProgrammingDraft extends Model
{
    protected $fillable = [
        'user_id',
        'gps_device_id',
        'sim_card_id',
        'gps_snapshot',
        'sim_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'gps_snapshot' => 'array',
            'sim_snapshot' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gpsDevice(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class);
    }

    public function simCard(): BelongsTo
    {
        return $this->belongsTo(SimCard::class);
    }
}
