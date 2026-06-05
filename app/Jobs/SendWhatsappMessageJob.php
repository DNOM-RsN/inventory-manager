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

    protected string $message;

    protected string $type;

    public function __construct(string $phone, string $message, string $type = 'reminder')
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (str_starts_with($phone, '52') && strlen($phone) === 12) {
            $phone = '521'.substr($phone, 2);
        }
        $this->phone = $phone;
        $this->message = $message;
        $this->type = $type;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        echo "[*] Iniciando envío de WhatsApp a: {$this->phone}...\n";
        $setting = WhatsappSetting::instance();

        // Validar si el bot QR (Canal A) está conectado
        if ($setting->qr_connection_status !== 'connected') {
            Log::channel('daily')->warning('No se pudo enviar mensaje: El bot QR no está conectado.', [
                'phone' => $this->phone,
            ]);

            // Registrar en el historial de actividad para que el usuario sepa que falló
            \App\Models\WhatsappLog::create([
                'phone' => $this->phone,
                'message' => $this->message,
                'status' => 'failed',
                'type' => $this->type,
                'error_message' => 'El bot QR no está conectado',
            ]);

            // Fallamos silenciosamente y liberamos el job (no es culpa de red, sino de estado)
            return;
        }

        // Obtener el token de seguridad y URL del microservicio Node.js
        // Por ahora asumimos que el microservicio Node está en el puerto 3000 localmente.
        // En producción esto debería venir de config()
        $botToken = trim((string) config('services.bot.api_token'));
        $botUrl = env('BOT_MICROSERVICE_URL', 'http://localhost:3000').'/api/bot/send';

        try {
            $response = Http::withToken($botToken)
                ->timeout(10)
                ->post($botUrl, [
                    'phone' => $this->phone,
                    'message' => $this->message,
                ]);

            if ($response->failed()) {
                // Si el microservicio devuelve 404, significa que validó que el número NO tiene WhatsApp
                if ($response->status() === 404) {
                    echo "[-] El número {$this->phone} no tiene WhatsApp. Abortando.\n";
                    \App\Models\WhatsappLog::create([
                        'phone' => $this->phone,
                        'message' => $this->message,
                        'status' => 'failed',
                        'type' => $this->type,
                        'error_message' => 'El número no está registrado en WhatsApp',
                    ]);

                    return;
                }

                echo '[!] Error del Microservicio: Status '.$response->status()."\n";
                \App\Models\WhatsappLog::create([
                    'phone' => $this->phone,
                    'message' => $this->message,
                    'status' => 'failed',
                    'type' => $this->type,
                    'error_message' => "Error HTTP {$response->status()}: ".$response->body(),
                ]);

                if ($response->serverError()) {
                    throw new \Exception('Microservicio retornó error 500');
                }
            } else {
                echo "[+] Mensaje enviado exitosamente a {$this->phone}\n";
                \App\Models\WhatsappLog::create([
                    'phone' => $this->phone,
                    'message' => $this->message,
                    'status' => 'sent',
                    'type' => $this->type,
                ]);
            }
        } catch (\Exception $e) {
            echo '[FATAL] Excepción: '.$e->getMessage()."\n";
            \App\Models\WhatsappLog::create([
                'phone' => $this->phone,
                'message' => $this->message,
                'status' => 'failed',
                'type' => $this->type,
                'error_message' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
