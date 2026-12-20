<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class HostingDeployCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:hosting-deploy-command {--root-htaccess : Genera el archivo .htaccess en la raíz para redirigir a public/ si cPanel no apunta a public/}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Prepara directorios de storage, limpia cachés y opcionalmente configura el .htaccess raíz para hosting compartido';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $requiredDirs = [
            storage_path('app/public'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/testing'),
            storage_path('framework/views'),
            storage_path('logs'),
            base_path('bootstrap/cache'),
            public_path('vouchers'),
            public_path('invoices'),
            public_path('comprobantes'),
            public_path('installation-documents'),
        ];

        foreach ($requiredDirs as $dir) {
            if (! File::exists($dir)) {
                File::makeDirectory($dir, 0775, true, true);
                $this->line("Directorio creado: {$dir}");
            }
        }

        // Limpiar archivos compilados obsoletos en bootstrap/cache antes de optimize:clear
        $staleCacheFiles = [
            base_path('bootstrap/cache/routes-v7.php'),
            base_path('bootstrap/cache/config.php'),
        ];

        foreach ($staleCacheFiles as $cacheFile) {
            if (File::exists($cacheFile)) {
                File::delete($cacheFile);
                $this->line("Caché eliminada: {$cacheFile}");
            }
        }

        if ($this->option('root-htaccess')) {
            $rootHtaccess = base_path('.htaccess');
            $htaccessContent = "<IfModule mod_rewrite.c>\n    RewriteEngine On\n    RewriteRule ^(.*)$ public/$1 [L]\n</IfModule>\n";
            File::put($rootHtaccess, $htaccessContent);
            $this->info('Archivo .htaccess raíz generado correctamente.');
        }

        $this->call('optimize:clear');
        $this->info('Entorno preparado correctamente para despliegue en hosting.');

        return self::SUCCESS;
    }
}
