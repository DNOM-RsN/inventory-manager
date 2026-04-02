<?php

namespace App\Listeners;

class LogSuccessfulLogin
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
     * @param  \Illuminate\Auth\Events\Login  $event
     */
    public function handle(object $event): void
    {
        if ($event instanceof \Illuminate\Auth\Events\Login && $event->user) {
            \App\Services\ActivityLogger::log(
                'login',
                'Seguridad',
                'Inicio de sesión exitoso',
                $event->user
            );
        }
    }
}
