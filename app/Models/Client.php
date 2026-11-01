<?php

namespace App\Models;

use App\CrmStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'client_type',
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
        'platform_code',
        'platform_direct_pc_link',
        'platform_direct_mobile_link',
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

    public function inventories()
    {
        return $this->hasMany(ClientInventory::class);
    }

    public function installationDocuments()
    {
        return $this->hasMany(InstallationDocument::class);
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

    public function generatePlatformCredentials(): void
    {
        if ($this->platform_username && $this->platform_password) {
            return; // Ya tiene credenciales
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

        $password = $this->platform_password ?: Str::password(8, true, true, false, false); // 8 chars, letras y números

        $this->update([
            'platform_username' => $username,
            'platform_password' => $password,
        ]);
    }

    // --- Dynamic Accessors for Platform Configuration ---

    public function getPlatformCompanyAttribute()
    {
        return app_setting('platform_default_company', 'fleet.fchn');
    }

    public function getPlatformUrlAttribute()
    {
        return app_setting('platform_default_name', 'GPS Control');
    }

    public function getPlatformPcUrlAttribute()
    {
        return app_setting('platform_default_pc_url', 'https://ms.sherutgps.com');
    }

    public function getPlatformMobileUrlAttribute()
    {
        return app_setting('platform_default_mobile_url', 'https://ms.sherutgps.com');
    }
}
