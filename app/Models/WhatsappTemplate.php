<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'content',
        'variables',
        'usage_count',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'usage_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Incrementa el contador de uso de la plantilla.
     */
    public function recordUsage(): void
    {
        $this->increment('usage_count');
    }
}
