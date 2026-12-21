<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientContract extends Model
{
    protected $guarded = [];

    protected $casts = [
        'start_date' => 'datetime',
        'next_payment_date' => 'datetime',
        'last_invoiced_at' => 'date',
        'billing_day' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function contractType()
    {
        return $this->belongsTo(ContractType::class);
    }

    public function gpsDevice()
    {
        return $this->belongsTo(GpsDevice::class);
    }

    public function externalDevice()
    {
        return $this->belongsTo(CrmExternalDevice::class, 'crm_external_device_id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistories()
    {
        return $this->hasMany(ClientStatusHistory::class);
    }

    public function getTotalPlanAmountAttribute(): float
    {
        $months = (int) ($this->contractType?->billing_period_months ?: 1);
        $planPrice = (float) ($this->contractType?->price ?: 0);
        $amount = (float) $this->amount;

        if ($months > 1) {
            if ($amount < $planPrice || $planPrice <= 0) {
                return $amount * $months;
            }

            return $amount;
        }

        return $amount ?: $planPrice;
    }

    public function getMonthlyAmountAttribute(): float
    {
        $months = (int) ($this->contractType?->billing_period_months ?: 1);
        $total = $this->total_plan_amount;

        return $months > 0 ? ($total / $months) : $total;
    }

    /**
     * Resolve the vehicle chassis/VIN from contract notes or installation document.
     */
    public function getVehicleVinAttribute(): ?string
    {
        if (! empty($this->notes)) {
            $normalizedNotes = str_replace(['\\r\\n', '\\n'], "\n", $this->notes);
            if (preg_match('/(?:VIN\/Chasis|Chasis|VIN)\s*:\s*([A-Za-z0-9\-]+)/i', $normalizedNotes, $matches) === 1) {
                $extracted = strtoupper(trim($matches[1]));
                if ($extracted !== '' && $extracted !== 'N/A') {
                    return $extracted;
                }
            }
        }

        $document = $this->findMatchingInstallationDocument();
        if ($document && ! empty($document->document_vin)) {
            return strtoupper(trim($document->document_vin));
        }

        return null;
    }

    /**
     * Find a matching technician installation document for this contract, if any exists.
     */
    public function findMatchingInstallationDocument(): ?InstallationDocument
    {
        $identifiers = $this->resolveUnitIdentifiers();
        $imei = $identifiers['imei'];
        $plate = $identifiers['plate'];

        if ($imei === null && $plate === null) {
            return null;
        }

        $baseQuery = function () {
            $query = InstallationDocument::with('technical');
            if ($this->client_id) {
                $query->where(function ($q) {
                    $q->where('client_id', $this->client_id)
                        ->orWhereNull('client_id');
                });
            }

            return $query;
        };

        if ($imei !== null) {
            $matchedByImei = $baseQuery()
                ->where(function ($q) use ($imei) {
                    $q->where('document_imei_written', $imei)
                        ->orWhere('document_imeigps', $imei);
                })
                ->latest('id')
                ->first();

            if ($matchedByImei) {
                return $matchedByImei;
            }
        }

        if ($plate !== null) {
            $normalizedPlate = strtolower(str_replace([' ', '-'], '', $plate));
            $ignoredPlates = ['', '0', '00', 'n/a', 'na', 'n/d', 'nd', 'sinplaca'];

            if (! in_array($normalizedPlate, $ignoredPlates, true)) {
                $matchedByPlate = $baseQuery()
                    ->whereRaw("LOWER(REPLACE(REPLACE(TRIM(document_plate), ' ', ''), '-', '')) = ?", [$normalizedPlate])
                    ->latest('id')
                    ->first();

                if ($matchedByPlate) {
                    return $matchedByPlate;
                }
            }
        }

        return null;
    }

    /**
     * Extract IMEI and vehicle plate associated with this contract.
     *
     * @return array{imei: ?string, plate: ?string}
     */
    protected function resolveUnitIdentifiers(): array
    {
        $imei = null;
        $plate = null;

        if ($this->gpsDevice) {
            if (! empty($this->gpsDevice->imei)) {
                $imei = trim((string) $this->gpsDevice->imei);
            }
            if (! empty($this->gpsDevice->vehicle_plate)) {
                $plate = trim((string) $this->gpsDevice->vehicle_plate);
            }
        } elseif ($this->externalDevice) {
            if (! empty($this->externalDevice->gps_imei)) {
                $imei = trim((string) $this->externalDevice->gps_imei);
            }
            if (! empty($this->externalDevice->vehicle_plate)) {
                $plate = trim((string) $this->externalDevice->vehicle_plate);
            }
        }

        return [
            'imei' => $imei,
            'plate' => $plate,
        ];
    }
}
