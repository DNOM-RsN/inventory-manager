<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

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
     * @param  \Illuminate\Auth\Events\Failed  $event
     * @return void
     */
    public function handle(object $event): void
    {
        if ($event instanceof \Illuminate\Auth\Events\Failed) {
            \App\Services\ActivityLogger::log(
                'failed_login',
                'Seguridad',
                'Intento de inicio de sesión fallido para: ' . ($event->credentials['email'] ?? 'desconocido'),
                $event->user, // Might be null
                ['credentials' => request()->except('password')]
            );
        }
    }
}
