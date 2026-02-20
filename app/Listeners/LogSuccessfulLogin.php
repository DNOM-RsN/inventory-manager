<?php

namespace App\Listeners;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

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
     * @return void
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
