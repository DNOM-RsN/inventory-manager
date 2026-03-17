<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryAuditItem extends Model
{
    protected $fillable = [
        'inventory_audit_id',
        'device_type',
        'device_id',
        'expected_identifier',
        'scanned_identifier',
        'box_code',
        'status',
        'scanned_by',
    ];

    // ─── Relations ───────────────────────────────────────────────

    public function audit(): BelongsTo
    {
        return $this->belongsTo(InventoryAudit::class, 'inventory_audit_id');
    }

    /**
     * Polymorphic-style relation: resolves the underlying device model.
     * Usage: $item->device -> returns a GpsDevice (or future SimCard, etc.)
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo($this->device_type ?? GpsDevice::class, 'device_id');
    }

    public function scannedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }
}
