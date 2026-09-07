<?php

namespace App\Listeners;

use App\Services\ActivityLogger;
use Illuminate\Auth\Events\Login;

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
     * @param  Login  $event
     */
    public function handle(object $event): void
    {
        if ($event instanceof Login && $event->user) {
            ActivityLogger::log(
                'login',
                'Seguridad',
                'Inicio de sesión exitoso',
                $event->user
            );
        }
    }
}
