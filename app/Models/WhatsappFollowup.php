<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappFollowup extends Model
{
    use HasFactory;

    protected $fillable = [
        'whatsapp_chat_id',
        'client_id',
        'whatsapp_account_id',
        'created_by',
        'scheduled_at',
        'message',
        'step_number',
        'type',
        'status',
        'is_automated',
        'sent_at',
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
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'is_automated' => 'boolean',
            'step_number' => 'integer',
        ];
    }

    /**
     * Conversación a la que pertenece el seguimiento.
     */
    public function chat(): BelongsTo
    {
        return $this->belongsTo(WhatsappChat::class, 'whatsapp_chat_id');
    }

    /**
     * Cliente asociado (si existe).
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /**
     * Línea de WhatsApp para enviar el seguimiento.
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }

    /**
     * Usuario que programó el seguimiento.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope para seguimientos listos para ser procesados.
     */
    public function scopeDue(Builder $query): Builder
    {
        return $query->where('status', 'pending')
            ->where('scheduled_at', '<=', now());
    }
}
