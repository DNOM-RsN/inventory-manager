<?php

namespace App\Jobs;

use App\Models\WhatsappSetting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendWhatsappMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * El número de reintentos permitidos.
     */
    public int $tries = 3;

    /**
     * Número de WhatsApp destino.
     */
    protected string $phone;

    /**
     * El cuerpo del mensaje a enviar.
     */
    protected string $message;

    /**
     * Create a new job instance.
     */
    public function __construct(string $phone, string $message)
    {
        // Limpiamos el número para asegurar formato numérico puro
        $this->phone = preg_replace('/[^0-9]/', '', $phone);
        $this->message = $message;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $setting = WhatsappSetting::instance();

        // Validar si el bot QR (Canal A) está conectado
        if ($setting->qr_connection_status !== 'connected') {
            Log::channel('daily')->warning('No se pudo enviar mensaje: El bot QR no está conectado.', [
                'phone' => $this->phone,
            ]);

            // Fallamos silenciosamente y liberamos el job (no es culpa de red, sino de estado)
            return;
        }

        // Obtener el token de seguridad y URL del microservicio Node.js
        // Por ahora asumimos que el microservicio Node está en el puerto 3000 localmente.
        // En producción esto debería venir de config()
        $botToken = config('services.bot_api_token');
        $botUrl = env('BOT_MICROSERVICE_URL', 'http://localhost:3000').'/api/bot/send';

        try {
            $response = Http::withToken($botToken)
                ->timeout(10)
                ->post($botUrl, [
                    'phone' => $this->phone,
                    'message' => $this->message,
                ]);

            if ($response->failed()) {
                Log::channel('daily')->error('Error HTTP enviando mensaje al microservicio Node', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                // Si es un error 500, lanzamos excepción para que el Job reintente
                if ($response->serverError()) {
                    throw new \Exception('Microservicio retornó error 500');
                }
            } else {
                Log::channel('daily')->info('Mensaje masivo enviado correctamente.', [
                    'phone' => $this->phone,
                ]);
            }
        } catch (\Exception $e) {
            Log::channel('daily')->error('Excepción al enviar mensaje de WhatsApp.', [
                'error' => $e->getMessage(),
                'phone' => $this->phone,
            ]);

            // Relanzar para que se ejecute el $tries de Laravel Queue
            throw $e;
        }
    }
}
