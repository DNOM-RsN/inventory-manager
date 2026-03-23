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

    public function getPhotoUrl(?string $path): string
    {
        if (empty($path)) {
            return '';
        }

        // Si es un ticket viejo que usó storeAs('public')
        if (str_starts_with($path, 'vehiculos/')) {
            return asset('storage/' . $path);
        }

        // Redireccionar si el path antiguo era "tickets/" al nuevo "archivos_tickets/"
        if (str_starts_with($path, 'tickets/')) {
            $path = str_replace('tickets/', 'archivos_tickets/', $path);
        }

        // Si es un ticket nuevo guardado directo en public con public_path()
        return asset($path);
    }
}
