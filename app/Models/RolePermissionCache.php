<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RolePermissionCache extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'role_id',
        'permission_slugs',
        'checksum',
        'cached_at',
    ];

    protected function casts(): array
    {
        return [
            'permission_slugs' => 'array',
            'cached_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
