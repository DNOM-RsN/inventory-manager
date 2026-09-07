<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SensorDocumentInstallation extends Model
{
    protected $table = 'sensors_document_installation';

    protected $fillable = [
        'installation_document_id',
        'sensor_type',
        'serial_number',
        'photo_path',
    ];

    public function installationDocument()
    {
        return $this->belongsTo(InstallationDocument::class, 'installation_document_id');
    }
}
