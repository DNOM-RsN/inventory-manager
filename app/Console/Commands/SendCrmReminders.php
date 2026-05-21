<?php

namespace App\Console\Commands;

use App\CrmStatus;
use App\Jobs\SendWhatsappMessageJob;
use App\Models\Client;
use App\Models\ClientContract;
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

        // 4. Recordatorios de Pago de Contrato
        if ($setting->toggle_contract_reminders) {
            $this->processContractReminders($today);
        } else {
            $this->info('- Recordatorios de Contratos están DESACTIVADOS.');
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
            $contract = $client->contracts()->where('status', 'active')->first();
            $amountFormat = $contract ? format_currency($contract->amount) : format_currency(0);
            $template = \App\Models\CrmTemplate::getRotative('promise_followup');

            if ($template) {
                $message = $template->parse([
                    'nombre' => $client->name,
                    'monto' => $amountFormat,
                    'fecha' => $today->format('d/m/Y'),
                ]);

                SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message)
                    ->delay(now()->addSeconds($delaySeconds));

                $client->update(['last_followup_at' => now()]);
                $delaySeconds += rand(60, 180);
            }
        }
    }

    /**
     * Procesa recordatorios generales para clientes estancados en "Pago Pendiente".
     */
    protected function processPaymentReminders(Carbon $today): void
    {
        $clients = Client::where('crm_status', CrmStatus::PagoPendiente)
            ->where(function ($query) use ($today) {
                $query->whereNull('last_followup_at')
                    ->orWhere('last_followup_at', '<', $today->copy()->subDays(2));
            })
            ->whereNotNull('whatsapp_number')
            ->get();

        $this->info("Encontrados {$clients->count()} clientes en Pago Pendiente estancados.");

        $delaySeconds = 30;

        foreach ($clients as $client) {
            $contract = $client->contracts()->where('status', 'active')->first();
            $amountFormat = $contract ? format_currency($contract->amount) : format_currency(0);
            $template = \App\Models\CrmTemplate::getRotative('payment_reminder');

            if ($template) {
                $message = $template->parse([
                    'nombre' => $client->name,
                    'monto' => $amountFormat,
                    'fecha' => $today->addDays(3)->format('d/m/Y'),
                ]);

                SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message)
                    ->delay(now()->addSeconds($delaySeconds));

                $client->update(['last_followup_at' => now()]);
                $delaySeconds += rand(60, 180);
            }
        }
    }

    /**
     * Envía un mensaje de satisfacción unos días después de la entrega (estado Entregado).
     */
    protected function processPostventaCheckin(Carbon $today): void
    {
        $clients = Client::where('crm_status', CrmStatus::Entregado)
            ->whereDate('updated_at', '<=', $today->copy()->subDays(2))
            ->whereNull('last_followup_at')
            ->whereNotNull('whatsapp_number')
            ->get();

        $this->info("Encontrados {$clients->count()} clientes para Check-in Postventa.");

        $delaySeconds = 15;

        foreach ($clients as $client) {
            $template = \App\Models\CrmTemplate::getRotative('post_sale');

            if ($template) {
                $message = $template->parse([
                    'nombre' => $client->name,
                    'vehiculo' => $client->active_plates ?? 'tu vehículo',
                ]);

                SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message)
                    ->delay(now()->addSeconds($delaySeconds));

                $client->update(['last_followup_at' => now()]);
                $client->changeStatus(CrmStatus::SeguimientoPostventa, null, 'Mensaje automático de Check-in enviado.');

                $delaySeconds += rand(60, 120);
            }
        }
    }

    /**
     * Envía recordatorios a clientes con contratos activos que tengan pagos próximos o vencidos.
     */
    protected function processContractReminders(Carbon $today): void
    {
        $contracts = ClientContract::with(['client', 'contractType'])
            ->where('status', 'active')
            ->where(function ($query) use ($today) {
                $query->whereDate('next_payment_date', $today->copy()->addDays(3))
                    ->orWhereDate('next_payment_date', $today)
                    ->orWhereDate('next_payment_date', $today->copy()->subDays(1));
            })
            ->get()
            ->filter(fn ($contract) => ! empty($contract->client->whatsapp_number));

        $this->info("Encontrados {$contracts->count()} contratos para recordatorio de pago.");

        $delaySeconds = 45;

        foreach ($contracts as $contract) {
            $client = $contract->client;
            $template = \App\Models\CrmTemplate::getRotative('contract_renewal');

            if ($template) {
                $paymentDate = $contract->next_payment_date->copy()->startOfDay();

                if ($paymentDate->isSameDay($today)) {
                    $contextPrefix = "⚠️ *RECORDATORIO DE PAGO HOY*\n";
                } elseif ($paymentDate->isPast()) {
                    $contextPrefix = "🚨 *AVISO DE PAGO VENCIDO*\n";
                } else {
                    $contextPrefix = "📅 *PRÓXIMO VENCIMIENTO DE CONTRATO*\n";
                }

                $baseMessage = $template->parse([
                    'nombre' => $client->name,
                    'monto' => format_currency($contract->amount),
                    'fecha' => $contract->next_payment_date->format('d/m/Y'),
                    'vehiculo' => $contract->vehicle_plates ?? 'tu unidad',
                ]);

                $message = $contextPrefix.$baseMessage;

                SendWhatsappMessageJob::dispatch($client->whatsapp_number, $message)
                    ->delay(now()->addSeconds($delaySeconds));

                $delaySeconds += rand(60, 180);
            }
        }
    }
}
