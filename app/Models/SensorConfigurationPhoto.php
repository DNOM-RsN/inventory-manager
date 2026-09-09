<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorConfigurationPhoto extends Model
{
    protected $fillable = [
        'sensor_document_installation_id',
        'photo_path',
    ];

    public function sensor()
    {
        return $this->belongsTo(SensorDocumentInstallation::class, 'sensor_document_installation_id');
    }
}
