<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketProtocol extends Model
{
    protected $fillable = [
        'ticket_id',
        'started_at',
        'completed_at',
        'step_current',
        'exterior_photos',
        'reception_observations',
        'installation_photos',
        'diagnostic',
        'solution',
        'new_connections',
        'final_photos',
    ];

    protected $casts = [
        'started_at'             => 'datetime',
        'completed_at'           => 'datetime',
        'exterior_photos'        => 'array',
        'reception_observations' => 'array',
        'installation_photos'    => 'array',
        'diagnostic'             => 'array',
        'solution'               => 'array',
        'new_connections'        => 'array',
        'final_photos'           => 'array',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
