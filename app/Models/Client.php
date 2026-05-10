<?php

namespace App\Models;

use App\CrmStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'tax_id',
        'notes',
        'is_active',
        // Campos CRM
        'crm_status',
        'whatsapp_number',
        'referred_by',
        'payment_promise_date',
        'last_followup_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'crm_status' => CrmStatus::class,
            'payment_promise_date' => 'date',
            'last_followup_at' => 'datetime',
        ];
    }

    // --- Relaciones ---

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function contracts()
    {
        return $this->hasMany(ClientContract::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /** Historial de cambios de estado CRM. */
    public function statusHistories()
    {
        return $this->hasMany(ClientStatusHistory::class)->latest();
    }

    /** Técnico que refirió al cliente. */
    public function referrer()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    // --- Helpers ---

    /**
     * Cambia el estado del cliente guardando el historial automáticamente.
     *
     * @param  int|null  $changedBy  ID del usuario que realiza el cambio
     */
    public function changeStatus(CrmStatus $newStatus, ?int $changedBy = null, ?string $notes = null): void
    {
        $oldStatus = $this->crm_status?->value;

        $this->update(['crm_status' => $newStatus]);

        $this->statusHistories()->create([
            'changed_by' => $changedBy,
            'old_status' => $oldStatus,
            'new_status' => $newStatus->value,
            'notes' => $notes,
        ]);
    }
}
