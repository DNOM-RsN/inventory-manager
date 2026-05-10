<?php

namespace App\Console\Commands;

use App\CrmStatus;
use App\Jobs\SendWhatsappMessageJob;
use App\Models\Client;
use App\Models\WhatsappSetting;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendCrmReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'crm:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Verifica el estado del CRM y envía notificaciones por WhatsApp (Promesas de Pago, Recordatorios, Postventa)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $setting = WhatsappSetting::instance();

        // Si el bot no está conectado, no tiene sentido despachar los jobs (fallarían de todas formas)
        if ($setting->qr_connection_status !== 'connected') {
            $this->warn('El bot de WhatsApp (Canal A) no está conectado. Abortando.');

            return Command::SUCCESS;
        }

        $this->info('Iniciando escaneo de recordatorios CRM...');
        $today = now()->startOfDay();

        // 1. Promesas de Pago (Hoy)
        if ($setting->toggle_promise_reminders) {
            $this->processPromiseReminders($today);
        } else {
            $this->info('- Recordatorios de Promesa de Pago están DESACTIVADOS.');
        }

        // 2. Recordatorios de Pago Pendiente (Ej: Cada 3 días)
        if ($setting->toggle_payment_reminders) {
            $this->processPaymentReminders($today);
        } else {
            $this->info('- Recordatorios de Pago Pendiente están DESACTIVADOS.');
        }

        // 3. Seguimiento Postventa (Ej: 2 días después de la entrega)
        if ($setting->toggle_postventa_checkin) {
            $this->processPostventaCheckin($today);
        } else {
            $this->info('- Check-in Postventa está DESACTIVADO.');
        }

        $this->info('Escaneo finalizado.');

        return Command::SUCCESS;
    }

    /**
     * Procesa a los clientes con promesa de pago pactada para el día de hoy.
     */
    protected function processPromiseReminders(Carbon $today): void
    {
        // Clientes en estado "Promesa de Pago", fecha para hoy, y que no se les haya dado seguimiento hoy
        $clients = Client::where('crm_status', CrmStatus::PromesaPago)
            ->whereDate('payment_promise_date', '=', $today)
            ->where(function ($query) use ($today) {
                $query->whereNull('last_followup_at')
                    ->orWhereDate('last_followup_at', '<', $today);
            })
            ->whereNotNull('whatsapp_number')
            ->get();

        $this->info("Encontradas {$clients->count()} promesas de pago para hoy.");

        // Simulamos el comportamiento humano añadiendo delays aleatorios para el Job
        // Evitamos saturar WhatsApp y parecer un bot robótico
        $delaySeconds = 0;

        foreach ($clients as $client) {
            $message = "Hola {$client->name} 👋, somos de la plataforma de GPS.\n\nTe escribimos para recordarte tu promesa de pago programada para el día de hoy.\n\nPor favor envíanos el comprobante cuando hayas realizado el pago respondiendo a este mensaje para actualizar tu estado en el sistema. ¡Gracias! 😊";

            // Enviar Job con retraso escalonado (1-3 minutos de separación)
            SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message)
                ->delay(now()->addSeconds($delaySeconds));

            // Actualizar fecha de seguimiento para no volver a enviar hoy
            $client->update(['last_followup_at' => now()]);

            // Aumentar el delay entre 60 y 180 segundos
            $delaySeconds += rand(60, 180);
        }
    }

    /**
     * Procesa recordatorios generales para clientes estancados en "Pago Pendiente".
     */
    protected function processPaymentReminders(Carbon $today): void
    {
        // Clientes que llevan en pago pendiente, y su último seguimiento fue hace más de 2 días
        $clients = Client::where('crm_status', CrmStatus::PagoPendiente)
            ->where(function ($query) use ($today) {
                $query->whereNull('last_followup_at')
                    ->orWhere('last_followup_at', '<', $today->copy()->subDays(2));
            })
            ->whereNotNull('whatsapp_number')
            ->get();

        $this->info("Encontrados {$clients->count()} clientes en Pago Pendiente estancados.");

        $delaySeconds = 30; // Diferente semilla de delay base para este bloque

        foreach ($clients as $client) {
            $message = "Hola {$client->name} 👋\n\nNotamos que tienes un pago pendiente en nuestro sistema. Para proceder con la activación/creación de tu cuenta, necesitamos el comprobante de pago.\n\nPuedes enviar la foto del depósito o transferencia directamente por aquí. Si ya lo enviaste, ignora este mensaje. ¡Estamos a la orden! 🚙";

            SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message)
                ->delay(now()->addSeconds($delaySeconds));

            $client->update(['last_followup_at' => now()]);

            $delaySeconds += rand(60, 180);
        }
    }

    /**
     * Envía un mensaje de satisfacción unos días después de la entrega (estado Entregado).
     */
    protected function processPostventaCheckin(Carbon $today): void
    {
        // Clientes en "Entregado", que pasaron a ese estado hace exactamente 2 días (usamos statusHistories o approx logic).
        // Por simplificar, si no han recibido followup y están Entregados, se les envía (asumiendo que acaban de crearse).
        // Podríamos usar el `updated_at` como proxy de cuándo cambió de estado.
        $clients = Client::where('crm_status', CrmStatus::Entregado)
            ->whereDate('updated_at', '<=', $today->copy()->subDays(2))
            ->whereNull('last_followup_at') // Solo enviamos el postventa UNA vez
            ->whereNotNull('whatsapp_number')
            ->get();

        $this->info("Encontrados {$clients->count()} clientes para Check-in Postventa.");

        $delaySeconds = 15;

        foreach ($clients as $client) {
            $message = "Hola {$client->name} 🌟,\n\nEsperamos que todo esté marchando excelente con tu nuevo sistema GPS instalado.\n\nTe escribimos para saber: ¿Ha estado funcionando todo bien? ¿Tienes alguna duda con la plataforma?\n\nEstamos a tu disposición ante cualquier consulta. ¡Feliz viaje! 🚗💨";

            SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message)
                ->delay(now()->addSeconds($delaySeconds));

            // Registramos el seguimiento
            $client->update(['last_followup_at' => now()]);
            // Opcional: auto-avanzar el CRM a "SeguimientoPostventa"
            $client->changeStatus(CrmStatus::SeguimientoPostventa, null, 'Mensaje automático de Check-in enviado.');

            $delaySeconds += rand(60, 120);
        }
    }
}
