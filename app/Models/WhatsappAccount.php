<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'session_id',
        'phone_number',
        'type',
        'status',
        'daily_limit',
        'sent_today',
        'last_sent_at',
        'last_connected_at',
        'is_active',
        'is_default',
        'meta_credentials',
        'notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'daily_limit' => 'integer',
            'sent_today' => 'integer',
            'last_sent_at' => 'datetime',
            'last_connected_at' => 'datetime',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'meta_credentials' => 'array',
        ];
    }

    /**
     * Relación con los chats de esta cuenta.
     */
    public function chats(): HasMany
    {
        return $this->hasMany(WhatsappChat::class);
    }

    /**
     * Relación con los mensajes enviados/recibidos por esta cuenta.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    /**
     * Indica si la cuenta aún tiene cupo de envíos para hoy.
     */
    public function hasAvailableDailyQuota(): bool
    {
        return $this->sent_today < $this->daily_limit;
    }

    /**
     * Incrementa el contador de envíos de hoy.
     */
    public function recordSentMessage(): void
    {
        $this->increment('sent_today');
        $this->update(['last_sent_at' => now()]);
    }
}
