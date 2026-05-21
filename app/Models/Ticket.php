<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    const STATUSES = [
        'open' => 'Abierto',
        'in_progress' => 'En Progreso',
        'waiting_client' => 'Esperando Cliente',
        'planned_review' => 'Revisión Planificada',
        'revision_process' => 'Proceso Revisión',
        'resolved' => 'Resuelto',
        'closed' => 'Cerrado',
        'reopened' => 'Reabierto',
    ];

    const PRIORITIES = [
        'low' => 'Baja',
        'medium' => 'Media',
        'high' => 'Alta',
        'urgent' => 'Urgente',
    ];

    protected $fillable = [
        'uuid',
        'user_id',
        'assigned_to',
        'subject',
        'description',
        'image_path',
        'priority',
        'status',
        'asset_type',
        'asset_id',
        'license_plate',
        'vehicle_plate',
        'imei',
        'vehicle_info',
        'cut_type',
        'reopened_at',
        'resolved_at',
        'closed_at',
        'distribution_point_id',
        'client_name',
        'client_phone',
        'vehicle_model',
    ];

    protected $casts = [
        'priority' => 'string',
        'status' => 'string',
        'reopened_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function distributionPoint()
    {
        return $this->belongsTo(DistributionPoint::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function asset()
    {
        return $this->morphTo();
    }

    public function gpsDevice()
    {
        return $this->belongsTo(GpsDevice::class, 'imei', 'imei');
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
        return match ($this->priority) {
            'urgent' => 'red',
            'high' => 'orange',
            'medium' => 'yellow',
            default => 'gray',
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'open' => 'blue',
            'in_progress' => 'indigo',
            'waiting_client' => 'amber',
            'planned_review' => 'purple',
            'revision_process' => 'fuchsia',
            'resolved' => 'emerald',
            'closed' => 'gray',
            'reopened' => 'rose',
            default => 'gray',
        };
    }

    public function canBeReopened(): bool
    {
        return in_array($this->status, ['resolved', 'closed']);
    }

    public function isEditable(): bool
    {
        return ! in_array($this->status, ['closed']);
    }

    public function getStoragePath(string $subfolder = ''): string
    {
        $plate = $this->vehicle_plate ?? $this->license_plate ?? 'SIN_PLACA';
        $plate = preg_replace('/[^A-Za-z0-9]/', '', strtoupper($plate));
        $base = "archivos_tickets/{$plate}/{$this->id}";

        return $subfolder ? "{$base}/{$subfolder}" : $base;
    }
}
