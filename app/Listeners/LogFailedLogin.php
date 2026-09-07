<?php

namespace App\Listeners;

use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Failed;

class LogFailedLogin
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  Failed  $event
     */
    public function handle(object $event): void
    {
        if ($event instanceof Failed) {
            ActivityLogger::log(
                'failed_login',
                'Seguridad',
                'Intento de inicio de sesión fallido para: '.($event->credentials['email'] ?? 'desconocido'),
                $event->user, // Might be null
                ['credentials' => request()->except('password')]
            );
        }
    }
}
