<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappSetting extends Model
{
    /**
     * Singleton de configuración. Solo existirá un registro con id=1.
     * Usar: WhatsappSetting::instance()
     */
    protected $fillable = [
        // Canal B (API Oficial)
        'official_access_token',
        'official_phone_number_id',
        'official_verify_token',
        // Canal A (QR)
        'qr_connection_status',
        'qr_last_connected_at',
        // Toggles de automatización
        'toggle_payment_reminders',
        'toggle_contract_reminders',
        'toggle_promise_reminders',
        'toggle_postventa_checkin',
        'toggle_auto_menu_response',
    ];

    protected function casts(): array
    {
        return [
            'qr_last_connected_at' => 'datetime',
            'toggle_payment_reminders' => 'boolean',
            'toggle_contract_reminders' => 'boolean',
            'toggle_promise_reminders' => 'boolean',
            'toggle_postventa_checkin' => 'boolean',
            'toggle_auto_menu_response' => 'boolean',
        ];
    }

    /**
     * Retorna la única instancia de configuración (patrón singleton en BD).
     * Si no existe, la crea con valores por defecto.
     */
    public static function instance(): static
    {
        return static::firstOrCreate(['id' => 1]);
    }
}
