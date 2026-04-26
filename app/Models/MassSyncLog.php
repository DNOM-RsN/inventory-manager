<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MassSyncLog extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'filename',
        'row_count',
        'raw_data',
        'summary'
    ];

    protected $casts = [
        'summary' => 'array'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
