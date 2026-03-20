<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    const STATUSES = [
        'open'           => 'Abierto',
        'in_progress'    => 'En Progreso',
        'waiting_client' => 'Esperando Cliente',
        'planned_review' => 'Revisión Planificada',
        'revision_process'=> 'Proceso Revisión',
        'resolved'       => 'Resuelto',
        'closed'         => 'Cerrado',
        'reopened'       => 'Reabierto',
    ];

    const PRIORITIES = [
        'low'    => 'Baja',
        'medium' => 'Media',
        'high'   => 'Alta',
        'urgent' => 'Urgente',
    ];
//Tabla de tickets
    protected $fillable = [
        'uuid',
        'user_id',
        'assigned_to',
        'subject',
        'description',
        'image_path',
        'priority',
        'status',
        'asset_id',
        'client_type',
        'client_id',
        'client_name',
        'location',
        'license_plate',
        'vehicle_plate',
        'imei',
        'vehicle_info',
        'cut_type',
        'reopened_at',
        'resolved_at',
        'closed_at',
    ];

    protected $casts = [
        'priority'    => 'string',
        'status'      => 'string',
        'reopened_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at'   => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function asset()
    {
        return $this->morphTo();
    }

    public function messages()
    {
        return $this->hasMany(TicketMessage::class)->orderBy('created_at');
    }

    public function replacement()
    {
        return $this->hasOne(TicketDeviceReplacement::class);
    }

    public function protocol()
    {
        return $this->hasOne(TicketProtocol::class);
    }

    public function priorityColor(): string
    {
        return match($this->priority) {
            'urgent' => 'red',
            'high'   => 'orange',
            'medium' => 'yellow',
            default  => 'gray',
        };
    }

    public function statusColor(): string
    {
        return match($this->status) {
            'open'           => 'blue',
            'in_progress'    => 'indigo',
            'waiting_client' => 'amber',
            'planned_review' => 'purple',
            'revision_process'=> 'fuchsia',
            'resolved'       => 'emerald',
            'closed'         => 'gray',
            'reopened'       => 'rose',
            default          => 'gray',
        };
    }

    public function getClientLabelAttribute(): string
    {
        if ($this->client_type === 'financiera' && $this->client) {
            return $this->client->name;
        }

        if ($this->client_type === 'externo' && !empty($this->client_name)) {
            return $this->client_name;
        }

        return 'Cliente Interno';
    }

    public function canBeReopened(): bool
    {
        return in_array($this->status, ['resolved', 'closed']);
    }

    public function isEditable(): bool
    {
        return !in_array($this->status, ['closed']);
    }
}
