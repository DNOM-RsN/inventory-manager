<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InstallationDocument extends Model
{
    protected $fillable = [
        'technical_id',
        'client_id',
        'client_type',
        'folio',
        'document_work_type',
        'document_name_alias_text',
        // Exterior
        'document_vehicle_front',
        'document_vehicle_rear',
        'document_vehicle_right',
        'document_vehicle_left',
        'document_vehicle_cabin',
        'document_vehicle_tachometer',
        // Vehicle Data (Text - Step 1)
        'document_device_type',
        'document_device_model',
        'document_plate',
        'document_type',
        'document_brand',
        'document_model',
        'document_year',
        // Photos
        'document_plate_photo',
        'document_vin_photo',
        'document_alias_photo',
        'document_vin',
        'document_alias',
        // Device Data
        'document_imeigps',
        'document_devicegps_photo',
        'document_imei_written',
        'document_iccid',
        'document_iccid_written',
        // New Fields
        'document_status_tachometer',
        'document_cut_type',
        'document_cut_location_photo',
        'document_cut_location',
        'document_final_vehicle_front',
        'document_final_vehicle_rear',
        'document_final_vehicle_right',
        'document_final_vehicle_left',
        'document_final_vehicle_cabin',
        'document_final_vehicle_tachometer',
        // General Observation
        'document_observation_general',
        // Monitoring Authorization
        'requires_monitoring_auth',
        'monitoring_authorized',
        // Status
        'status',
        // Revision Fields
        'revision_category',
        'revision_diagnostic',
        'revision_solution',
        'old_imei',
        'new_imei',
        'revision_evidence_photos',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'revision_category' => 'array',
            'revision_evidence_photos' => 'array',
            'requires_monitoring_auth' => 'boolean',
            'monitoring_authorized' => 'boolean',
        ];
    }

    /**
     * Get the formatted folio.
     */
    public function getFormattedFolioAttribute(): string
    {
        $alias = $this->document_name_alias_text ? strtoupper(trim($this->document_name_alias_text)) : 'SIN-ALIAS';

        return 'DOC-'.$alias.'-'.str_pad($this->folio, 8, '0', STR_PAD_LEFT);
    }

    /**
     * Relación: Un acta puede tener muchos sensores asociados
     */
    public function sensors(): HasMany
    {
        return $this->hasMany(SensorDocumentInstallation::class);
    }

    public function technical()
    {
        return $this->belongsTo(User::class, 'technical_id');
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Scope para ordenar priorizando actas en borrador y en progreso al inicio.
     */
    public function scopeOrderByStatusPriority(Builder $query): Builder
    {
        return $query->orderByRaw("CASE 
            WHEN status IN ('draft', 'pending') THEN 1 
            WHEN requires_monitoring_auth = 1 AND monitoring_authorized = 0 THEN 2
            WHEN status = 'completed' THEN 3 
            WHEN status = 'canceled' THEN 4 
            ELSE 5 
        END ASC");
    }

    /**
     * Resolve the GPS IMEI captured on this document or from a matching service contract.
     */
    public function resolveServiceImei(?ClientContract $contract = null): ?string
    {
        if (! empty($this->document_imei_written)) {
            return trim((string) $this->document_imei_written);
        }

        if ($contract) {
            if ($contract->gpsDevice && ! empty($contract->gpsDevice->imei)) {
                return trim((string) $contract->gpsDevice->imei);
            }
            if ($contract->externalDevice && ! empty($contract->externalDevice->gps_imei)) {
                return trim((string) $contract->externalDevice->gps_imei);
            }
        }

        if (! $this->client_id) {
            return null;
        }

        $contracts = ClientContract::with(['gpsDevice', 'externalDevice'])
            ->where('client_id', $this->client_id)
            ->latest('id')
            ->get();

        $normalizedDocPlate = null;
        if (! empty($this->document_plate)) {
            $normalizedDocPlate = strtolower(str_replace([' ', '-'], '', trim((string) $this->document_plate)));
        }

        foreach ($contracts as $candidate) {
            $candidatePlate = null;
            $candidateImei = null;

            if ($candidate->gpsDevice) {
                if (! empty($candidate->gpsDevice->vehicle_plate)) {
                    $candidatePlate = strtolower(str_replace([' ', '-'], '', trim((string) $candidate->gpsDevice->vehicle_plate)));
                }
                if (! empty($candidate->gpsDevice->imei)) {
                    $candidateImei = trim((string) $candidate->gpsDevice->imei);
                }
            } elseif ($candidate->externalDevice) {
                if (! empty($candidate->externalDevice->vehicle_plate)) {
                    $candidatePlate = strtolower(str_replace([' ', '-'], '', trim((string) $candidate->externalDevice->vehicle_plate)));
                }
                if (! empty($candidate->externalDevice->gps_imei)) {
                    $candidateImei = trim((string) $candidate->externalDevice->gps_imei);
                }
            }

            if ($candidateImei !== null && $normalizedDocPlate !== null && $candidatePlate === $normalizedDocPlate) {
                return $candidateImei;
            }
        }

        return null;
    }
}
