<?php

namespace App\Jobs;

use App\Models\WhatsappLog;
use App\Services\WhatsappDispatcherService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendWhatsappMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * El número de reintentos permitidos.
     */
    public int $tries = 2;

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
    public function handle(WhatsappDispatcherService $dispatcher): void
    {
        echo "[*] [CRMCC] Despachando WhatsApp a: {$this->phone}...\n";

        try {
            $result = $dispatcher->sendTextMessage(
                phone: $this->phone,
                rawText: $this->message,
                senderType: 'system_template'
            );

            if ($result['success']) {
                echo "[+] Mensaje despachado exitosamente a {$this->phone} vía cuenta ID [{$result['account_id']}]\n";
                WhatsappLog::create([
                    'phone' => $this->phone,
                    'message' => $result['message'],
                    'status' => 'sent',
                    'type' => $this->type,
                ]);
            } else {
                echo "[-] Fallo en despacho a {$this->phone}: {$result['error']}\n";
                WhatsappLog::create([
                    'phone' => $this->phone,
                    'message' => $result['message'],
                    'status' => 'failed',
                    'type' => $this->type,
                    'error_message' => $result['error'] ?? 'Error desconocido al despachar',
                ]);
            }
        } catch (\Throwable $e) {
            Log::channel('daily')->error('Excepción despachando WhatsApp: '.$e->getMessage(), [
                'phone' => $this->phone,
            ]);

            WhatsappLog::create([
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
