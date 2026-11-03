<?php

namespace App\Jobs;

use App\Models\WhatsappChat;
use App\Models\WhatsappSetting;
use App\Services\SpintaxParserService;
use App\Services\WhatsappAiService;
use App\Services\WhatsappDispatcherService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessIncomingWhatsappMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public int $chatId,
        public string $incomingText
    ) {}

    public function handle(
        WhatsappAiService $aiService,
        WhatsappDispatcherService $dispatcher,
        SpintaxParserService $spintaxParser
    ): void {
        $chat = WhatsappChat::find($this->chatId);
        if (! $chat) {
            return;
        }

        if ($chat->ai_enabled) {
            $dispatcher->sendChatPresence($chat->phone_number, 'composing', $chat->whatsapp_account_id);
        }

        $result = $aiService->processMessage($chat, $this->incomingText);

        if (! empty($result['response'])) {
            $senderType = ($result['action'] === 'human_handoff') ? 'system_template' : 'ai_bot';

            $dispatcher->sendTextMessage(
                phone: $chat->phone_number,
                rawText: $result['response'],
                variables: [
                    'cliente' => $chat->contact_name ?? 'Estimado cliente',
                ],
                preferredAccountId: $chat->whatsapp_account_id,
                senderType: $senderType
            );

            return;
        }

        // Si la IA está desactivada, evaluar si hay un mensaje de bienvenida/fuera de horario configurado
        if ($result['action'] === 'ai_disabled') {
            $setting = WhatsappSetting::instance();
            if ($setting->toggle_auto_menu_response && $chat->messages()->count() <= 2) {
                $welcomeTemplate = '{Hola|Buen día|Hola qué tal} {cliente}, {gracias por escribirnos|un gusto saludarte}. {En un momento|En breve} un asesor de nuestro equipo te atenderá.';
                $dispatcher->sendTextMessage(
                    phone: $chat->phone_number,
                    rawText: $welcomeTemplate,
                    variables: [
                        'cliente' => $chat->contact_name ?? '',
                    ],
                    preferredAccountId: $chat->whatsapp_account_id,
                    senderType: 'system_template'
                );
            }
        }
    }
}
