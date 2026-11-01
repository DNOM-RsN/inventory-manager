<?php

namespace App\Console\Commands;

use App\Models\WhatsappFollowup;
use App\Services\WhatsappDispatcherService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessWhatsappFollowupsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'whatsapp:process-followups';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Procesa y despacha seguimientos automáticos programados de WhatsApp CRM';

    /**
     * Execute the console command.
     */
    public function handle(WhatsappDispatcherService $dispatcher): int
    {
        $dueFollowups = WhatsappFollowup::due()
            ->where('is_automated', true)
            ->with(['chat', 'account', 'client'])
            ->limit(30)
            ->get();

        if ($dueFollowups->isEmpty()) {
            return self::SUCCESS;
        }

        $this->info("Procesando {$dueFollowups->count()} seguimientos pendientes...");

        foreach ($dueFollowups as $followup) {
            $chat = $followup->chat;
            if (! $chat) {
                $followup->update(['status' => 'cancelled', 'notes' => 'Chat inexistente']);

                continue;
            }

            // Si el cliente respondió después de programar el seguimiento y el tipo es 'interest_followup',
            // verificar si ya interactuó para no enviar mensajes redundantes
            $hasReplied = $chat->messages()
                ->where('direction', 'inbound')
                ->where('created_at', '>', $followup->created_at)
                ->exists();

            if ($hasReplied && $followup->type === 'interest_followup') {
                $followup->update([
                    'status' => 'cancelled',
                    'notes' => 'Cancelado automáticamente: El cliente ya interactuó con un asesor.',
                ]);
                $this->line("Seguimiento #{$followup->id} cancelado porque el cliente ya interactuó.");

                continue;
            }

            $clientName = $followup->client?->name ?? $chat->contact_name ?? 'Estimado cliente';
            $variables = [
                'cliente' => $clientName,
                'nombre' => $clientName,
                'fecha' => now()->format('d/m/Y'),
            ];

            try {
                $result = $dispatcher->sendTextMessage(
                    phone: $chat->phone_number,
                    rawText: $followup->message,
                    variables: $variables,
                    preferredAccountId: $followup->whatsapp_account_id ?? $chat->whatsapp_account_id,
                    senderType: 'followup_bot'
                );

                if (! empty($result['success'])) {
                    $followup->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]);
                    $this->info("Seguimiento #{$followup->id} enviado a {$chat->phone_number}");
                } else {
                    $followup->update([
                        'notes' => 'Fallo al despachar: '.($result['error'] ?? 'Error desconocido'),
                    ]);
                    $this->warn("Seguimiento #{$followup->id} no se pudo enviar: ".($result['error'] ?? ''));
                }
            } catch (\Throwable $e) {
                Log::error("Error procesando seguimiento #{$followup->id}: {$e->getMessage()}");
                $followup->update([
                    'notes' => 'Excepción: '.$e->getMessage(),
                ]);
            }
        }

        return self::SUCCESS;
    }
}
