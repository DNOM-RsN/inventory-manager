<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketDeviceReplacement extends Model
{
    protected $fillable = [
        'ticket_id',
        'old_gps_id',
        'new_gps_id',
        'old_imei',
        'new_imei',
        'old_iccid',
        'new_iccid',
        'reason',
        'imei_photo_path',
        'iccid_photo_path',
        'old_imei_visible_photo',
        'new_imei_visible_photo',
        'old_iccid_visible_photo',
        'new_iccid_visible_photo',
        'requested_by',
        'approved_by',
        'status',
        'rejection_reason',
        'approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function oldGps(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class, 'old_gps_id');
    }

    public function newGps(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class, 'new_gps_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function getPhotoUrl(?string $path): string
    {
        if (empty($path)) {
            return '';
        }

        if (str_starts_with($path, 'vehiculos/')) {
            return asset('storage/' . $path);
        }

        if (str_starts_with($path, 'tickets/')) {
            $path = str_replace('tickets/', 'archivos_tickets/', $path);
        }

        return asset($path);
    }
}
