<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappChat extends Model
{
    use HasFactory;

    protected $fillable = [
        'whatsapp_account_id',
        'client_id',
        'phone_number',
        'contact_name',
        'unread_count',
        'last_message',
        'last_message_at',
        'ai_enabled',
        'requires_human_attention',
        'status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unread_count' => 'integer',
            'last_message_at' => 'datetime',
            'ai_enabled' => 'boolean',
            'requires_human_attention' => 'boolean',
        ];
    }

    /**
     * Cuenta de WhatsApp asignada al chat.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }

    /**
     * Cliente del CRM vinculado.
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /**
     * Mensajes de la conversación.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    /**
     * Seguimientos programados para este chat.
     */
    public function followups(): HasMany
    {
        return $this->hasMany(WhatsappFollowup::class, 'whatsapp_chat_id')->orderBy('scheduled_at', 'asc');
    }
}
