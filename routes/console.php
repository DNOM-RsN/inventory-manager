<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:sync-gps-batch-status')->dailyAt('23:00');
Schedule::command('crm:send-reminders')->dailyAt('09:00'); // Ejecutar escaneo CRM todos los días a las 9 AM
Schedule::command('whatsapp:process-followups')->everyMinute();
Schedule::command('session:prune --hours=24')->daily();
