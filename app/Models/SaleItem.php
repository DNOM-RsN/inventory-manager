<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_id',
        'itemable_id',
        'itemable_type',
        'quantity',
        'price',
    ];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function itemable()
    {
        return $this->morphTo();
    }

    /**
     * Obtiene el nombre formateado del producto o servicio.
     */
    public function getFormattedNameAttribute(): string
    {
        if (! $this->itemable) {
            return 'Producto eliminado';
        }

        $basename = class_basename($this->itemable_type);

        return match ($basename) {
            'GpsDevice' => 'GPS '.($this->itemable->model ?? ''),
            'CrmExternalDevice' => 'Dispositivo Externo',
            'SimCard' => 'SimCard',
            'ClientContract' => 'Servicio',
            default => $this->itemable->name ?? ($this->itemable->model ?? 'Producto / Servicio'),
        };
    }

    /**
     * Obtiene los detalles formateados (IMEI, SIM, Contratos asociados) como un arreglo.
     */
    public function getFormattedDetailsAttribute(): array
    {
        $details = [];

        if (! $this->itemable) {
            return $details;
        }

        $basename = class_basename($this->itemable_type);

        if ($basename === 'GpsDevice') {
            $details[] = 'IMEI: '.$this->itemable->imei;
            if ($this->itemable->simCard) {
                $details[] = 'SIM: '.$this->itemable->simCard->iccid;
            }

            $contract = ($this->itemable->relationLoaded('contracts') ? $this->itemable->contracts->first() : null)
                ?? ClientContract::with('contractType')->where('gps_device_id', $this->itemable_id)->first();

            if ($contract && $contract->contractType) {
                $details[] = 'Servicio: '.$contract->contractType->name;
            } else {
                $details[] = 'Venta de equipo';
            }
        } elseif ($basename === 'CrmExternalDevice') {
            if ($this->itemable->gps_imei) {
                $details[] = 'IMEI: '.$this->itemable->gps_imei;
            }
            if ($this->itemable->sim_iccid) {
                $details[] = 'SIM: '.$this->itemable->sim_iccid;
            }

            $contract = ($this->itemable->relationLoaded('contracts') ? $this->itemable->contracts->first() : null)
                ?? ClientContract::with('contractType')->where('crm_external_device_id', $this->itemable_id)->first();

            if ($contract && $contract->contractType) {
                $details[] = 'Servicio: '.$contract->contractType->name;
            } else {
                $details[] = 'Venta de equipo';
            }
        } elseif ($basename === 'SimCard') {
            $details[] = 'ICCID: '.$this->itemable->iccid;
        } elseif ($basename === 'ClientContract') {
            if ($this->itemable->contractType) {
                $details[] = $this->itemable->contractType->name;
            }
        }

        return $details;
    }
}
