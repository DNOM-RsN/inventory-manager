<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'user_id',
        'total_amount',
        'status',
        'notes',
        'sale_type',
        'void_reason',
        'voided_at',
        'voided_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function commissions()
    {
        return $this->hasMany(Commission::class);
    }

    public function voidedBy()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    /**
     * @throws \Exception
     */
    public function canBeVoided(): bool
    {
        return ! $this->isVoided()
            && ! $this->commissions()->where('status', 'paid_to_technician')->exists();
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'voided');
    }

    public function scopeVoided($query)
    {
        return $query->where('status', 'voided');
    }

    public function getVehiclePlateAttribute()
    {
        $item = $this->items()->first();
        if ($item && $item->itemable) {
            return $item->itemable->vehicle_plate;
        }

        $contract = $this->client->contracts()->latest()->first();
        if ($contract) {
            if ($contract->gpsDevice) {
                return $contract->gpsDevice->vehicle_plate;
            }
            if ($contract->externalDevice) {
                return $contract->externalDevice->vehicle_plate;
            }
        }

        $payment = $this->client->payments()->latest()->first();
        if ($payment) {
            return $payment->vehicle_plate;
        }

        return 'N/A';
    }

    /**
     * Etiqueta legible para el tipo de venta.
     */
    public function getSaleTypeLabelAttribute(): string
    {
        return match ($this->sale_type) {
            'venta' => 'Venta de Equipo',
            'servicio' => 'Servicio GPS',
            'venta_especial' => 'Venta Especial',
            'prospecto' => 'Prospecto',
            default => 'Venta General',
        };
    }

    /**
     * Clases de estilo para el badge del tipo de venta.
     */
    public function getSaleTypeBadgeClassesAttribute(): string
    {
        return match ($this->sale_type) {
            'venta' => 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-500/20 dark:text-blue-300 dark:border-blue-500/30',
            'servicio' => 'bg-emerald-100 text-emerald-800 border-emerald-200 dark:bg-emerald-500/20 dark:text-emerald-300 dark:border-emerald-500/30',
            'venta_especial' => 'bg-purple-100 text-purple-800 border-purple-200 dark:bg-purple-500/20 dark:text-purple-300 dark:border-purple-500/30',
            'prospecto' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-500/20 dark:text-amber-300 dark:border-amber-500/30',
            default => 'bg-gray-100 text-gray-800 border-gray-200 dark:bg-gray-700/40 dark:text-gray-300 dark:border-gray-600',
        };
    }

    /**
     * Resuelve el nombre del plan o concepto del servicio asociado a la venta.
     */
    public function getPlanNameAttribute(): string
    {
        // 1. Buscar en los items de la venta
        if ($this->relationLoaded('items') || $this->items()->exists()) {
            foreach ($this->items as $item) {
                if ($item->itemable) {
                    if (method_exists($item->itemable, 'contracts') && $item->itemable->contracts) {
                        $contract = $item->itemable->contracts->first();
                        if ($contract && $contract->contractType) {
                            return $contract->contractType->name;
                        }
                    }

                    if (class_basename($item->itemable_type) === 'ClientContract' && $item->itemable->contractType) {
                        return $item->itemable->contractType->name;
                    }
                }
            }
        }

        // 2. Fallback a los contratos del cliente
        if ($this->client) {
            $clientContract = $this->client->relationLoaded('contracts')
                ? $this->client->contracts->first()
                : $this->client->contracts()->with('contractType')->latest()->first();

            if ($clientContract && $clientContract->contractType) {
                return $clientContract->contractType->name;
            }

            // 3. Fallback al último pago registrado del cliente con nombre de plan
            $clientPayment = $this->client->relationLoaded('payments')
                ? $this->client->payments->first(fn ($p) => ! empty($p->plan_name))
                : $this->client->payments()->whereNotNull('plan_name')->latest()->first();

            if ($clientPayment && ! empty($clientPayment->plan_name)) {
                return $clientPayment->plan_name;
            }
        }

        if ($this->sale_type === 'venta_especial') {
            return 'Venta Especial';
        }

        return 'N/D';
    }
}
