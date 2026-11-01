<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'content',
        'variables',
        'usage_count',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'usage_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Título de la plantilla oficial de envío de credenciales de plataforma GPS.
     */
    public const CREDENTIALS_TITLE = 'Credenciales de Acceso Plataforma GPS';

    /**
     * Contenido por defecto de la plantilla de credenciales (sin emojis, formato WhatsApp).
     */
    public static function defaultCredentialsContent(): string
    {
        return "Hola, buen día {cliente},\n\n"
            ."Le saluda el Equipo de Monitoreo de *FUELCHECK*.\n\n"
            ."Le compartimos sus credenciales de acceso a la plataforma GPS, junto con los enlaces para ingresar desde su computadora o teléfono móvil.\n\n"
            ."*Compañía:* {compania}\n"
            ."*Usuario:* {usuario}\n"
            ."*Contraseña:* {contrasena}\n"
            ."*Plataforma:* {plataforma}\n\n"
            ."*Acceso PC:* {acceso_pc}\n"
            ."*Acceso Móvil:* {acceso_movil}\n\n"
            ."*ACCESOS DIRECTOS*\n"
            ."Con estos enlaces puede ingresar directamente a la plataforma, sin necesidad de escribir su usuario y contraseña.\n\n"
            ."*PC:* {directo_pc}\n"
            ."*Móvil:* {directo_movil}\n\n"
            ."Asimismo, le agradeceríamos indicarnos su disponibilidad de horario para coordinar la capacitación según su agenda.\n\n"
            ."Quedamos atentos a su confirmación.\n\n"
            .'Muchas gracias y bienvenido a la plataforma.';
    }

    /**
     * Incrementa el contador de uso de la plantilla.
     */
    public function recordUsage(): void
    {
        $this->increment('usage_count');
    }
}
