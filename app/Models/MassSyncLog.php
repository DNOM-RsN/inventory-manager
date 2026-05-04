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
        'summary',
    ];

    protected $casts = [
        'summary' => 'array',
    ];

    /**
     * Columnas ligeras (excluye raw_data que puede ser masivo y causar
     * SQLSTATE[01004]: String data, right truncated en el servidor de producción).
     */
    public const LIGHTWEIGHT_COLUMNS = [
        'id', 'user_id', 'type', 'filename', 'row_count', 'summary', 'created_at', 'updated_at',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Sobrescribir la resolución de route model binding para excluir raw_data
     * y evitar errores de truncado en servidores con max_allowed_packet bajo.
     */
    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->select(self::LIGHTWEIGHT_COLUMNS)
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->first();
    }
}
