<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class WhatsappBotCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'bot {action=start : Inicia, monitorea o detiene el bot (start, status, stop, restart)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Inicia, monitorea o detiene el microservicio Node.js de WhatsApp Baileys';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $action = strtolower((string) $this->argument('action'));
        $port = (int) env('BOT_PORT', 3000);

        return match ($action) {
            'status' => $this->showStatus($port),
            'stop' => $this->stopBot($port),
            'restart' => $this->restartBot($port),
            default => $this->startBot($port),
        };
    }

    /**
     * Comprueba si el puerto local está escuchando.
     */
    protected function isRunning(int $port): bool
    {
        $connection = @fsockopen('127.0.0.1', $port, $errno, $errstr, 1);
        if (is_resource($connection)) {
            fclose($connection);

            return true;
        }

        return false;
    }

    /**
     * Muestra el estado actual y las sesiones activas del microservicio.
     */
    protected function showStatus(int $port): int
    {
        if (! $this->isRunning($port)) {
            $this->warn("El microservicio de WhatsApp no esta activo en el puerto {$port}.");
            $this->line('Para iniciarlo ejecuta: php artisan bot');

            return 1;
        }

        $this->info("El microservicio de WhatsApp esta ACTIVO en el puerto {$port}.");

        $botToken = trim((string) env('BOT_API_TOKEN'));
        try {
            $response = Http::withToken($botToken)->timeout(3)->get("http://127.0.0.1:{$port}/api/sessions");
            if ($response->successful()) {
                $sessions = $response->json('sessions', []);
                if (! empty($sessions)) {
                    $this->table(['Sesion ID', 'Estado', 'Telefono'], array_map(fn ($s) => [
                        $s['sessionId'] ?? 'default',
                        $s['status'] ?? 'unknown',
                        $s['phone'] ?? 'N/A',
                    ], $sessions));
                } else {
                    $this->line('Conectado, pero no hay sesiones registradas actualmente.');
                }
            }
        } catch (\Throwable $e) {
            $this->line("Servidor respondiendo en el puerto {$port}.");
        }

        return 0;
    }

    /**
     * Detiene el microservicio en ejecución.
     */
    protected function stopBot(int $port): int
    {
        $this->info("Deteniendo el microservicio en el puerto {$port}...");

        if (PHP_OS_FAMILY === 'Windows') {
            exec("for /f \"tokens=5\" %a in ('netstat -aon ^| find \":{$port}\" ^| find \"LISTENING\"') do taskkill /f /pid %a 2>nul");
        } else {
            exec("fuser -k {$port}/tcp 2>/dev/null || true");
        }

        sleep(1);

        if (! $this->isRunning($port)) {
            $this->info('Microservicio detenido correctamente.');

            return 0;
        }

        $this->warn("No se pudo liberar el puerto {$port} automaticamente.");

        return 1;
    }

    /**
     * Reinicia el microservicio.
     */
    protected function restartBot(int $port): int
    {
        $this->stopBot($port);

        return $this->startBot($port);
    }

    /**
     * Inicia el microservicio con salida interactiva en consola.
     */
    protected function startBot(int $port): int
    {
        if ($this->isRunning($port)) {
            $this->info("El microservicio de WhatsApp ya esta en ejecucion en el puerto {$port}.");

            return $this->showStatus($port);
        }

        $scriptPath = base_path('whatsapp-microservice/index.js');
        if (! file_exists($scriptPath)) {
            $this->error("No se encontro el archivo del microservicio en: {$scriptPath}");

            return 1;
        }

        $this->info("Iniciando microservicio de WhatsApp en el puerto {$port}...");
        $this->line('Presiona CTRL+C para detener el proceso en cualquier momento.');
        $this->newLine();

        $process = new Process(['node', 'whatsapp-microservice/index.js'], base_path());
        $process->setTimeout(null);

        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });

        return $process->getExitCode() ?? 0;
    }
}
