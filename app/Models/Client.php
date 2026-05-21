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
        'platform_username',
        'platform_password',
        'platform_company',
        'platform_code',
        'platform_url',
        'platform_pc_url',
        'platform_mobile_url',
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

        // Auto-generar credenciales si pasa a ProcesoCreacion o Entregado y no las tiene
        if (in_array($newStatus, [CrmStatus::ProcesoCreacion, CrmStatus::Entregado]) && empty($this->platform_username)) {
            $this->generatePlatformCredentials();
        }

        $this->update(['crm_status' => $newStatus]);

        $this->statusHistories()->create([
            'changed_by' => $changedBy,
            'old_status' => $oldStatus,
            'new_status' => $newStatus->value,
            'notes' => $notes,
        ]);
    }

    /**
     * Genera un usuario, contraseña, código único y enlaces para el cliente.
     */
    public function generatePlatformCredentials(): void
    {
        if ($this->platform_username && $this->platform_code) {
            return; // Ya tiene todo
        }

        $username = $this->platform_username;
        if (! $username) {
            // Usuario: primera palabra del nombre + ID corto o aleatorio (ej. darwin123)
            $firstName = strtolower(explode(' ', trim($this->name))[0]);
            $firstName = preg_replace('/[^a-z0-9]/', '', $firstName);
            $randomSuffix = rand(100, 999);
            $username = $firstName.$randomSuffix;

            // Validar que sea único
            while (self::where('platform_username', $username)->exists()) {
                $username = $firstName.rand(1000, 9999);
            }
        }

        // Código de 6 dígitos único
        $code = (string) rand(100000, 999999);
        while (self::where('platform_code', $code)->exists()) {
            $code = (string) rand(100000, 999999);
        }

        $password = \Illuminate\Support\Str::password(8, true, true, false, false); // 8 chars, letras y números

        $this->update([
            'platform_username' => $username,
            'platform_password' => $password,
            'platform_company' => $this->platform_company ?: 'fleet.fchn',
            'platform_code' => $this->platform_code ?: $code,
            'platform_url' => $this->platform_url ?: 'GPS Control',
            'platform_pc_url' => $this->platform_pc_url ?: 'https://gps.gpscontrol.com',
            'platform_mobile_url' => $this->platform_mobile_url ?: 'https://m.gpscontrol.com',
        ]);
    }
}
