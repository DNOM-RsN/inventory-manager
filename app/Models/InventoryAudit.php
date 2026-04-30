<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryAudit extends Model
{
    use HasFactory;

    protected $fillable = [
        'warehouse_id',
        'name',
        'status',
        'notes',
        'created_by',
        'completed_by',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // ─── Relations ───────────────────────────────────────────────

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InventoryAuditItem::class);
    }

    // ─── Helpers / Scopes ────────────────────────────────────────

    public function matchedItems(): HasMany
    {
        return $this->hasMany(InventoryAuditItem::class)->where('status', 'matched');
    }

    public function missingItems(): HasMany
    {
        return $this->hasMany(InventoryAuditItem::class)->where('status', 'missing');
    }

    public function surplusItems(): HasMany
    {
        return $this->hasMany(InventoryAuditItem::class)->where('status', 'surplus');
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['pending', 'in_progress']);
    }

    public function progressPercent(): int
    {
        $total = $this->items()->count();
        if ($total === 0) {
            return 0;
        }
        $counted = $this->items()->where('status', '!=', 'missing')->count();

        return (int) round(($counted / $total) * 100);
    }
}
