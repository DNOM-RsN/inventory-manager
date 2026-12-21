<?php

use App\Models\AppSetting;
use App\Services\MediaService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

if (! function_exists('app_setting')) {
    /**
     * Helper global para acceder a la configuración de la aplicación usando Caché.
     */
    function app_setting(string $key, $default = null)
    {
        $settings = Cache::rememberForever('app_settings', function () {
            if (Schema::hasTable('app_settings')) {
                return AppSetting::pluck('value', 'key')->toArray();
            }

            return [];
        });

        return array_key_exists($key, $settings) && ! is_null($settings[$key]) ? $settings[$key] : $default;
    }
}

if (! function_exists('format_date')) {
    /**
     * Formatea una fecha según la configuración global del sistema lo permita.
     */
    function format_date($date, bool $withTime = true): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $format = app_setting('date_format', 'd/m/Y');

        if ($withTime) {
            $format .= ' H:i';
        }

        return $carbon->format($format);
    }
}

if (! function_exists('format_currency')) {
    /**
     * Formatea un monto con el símbolo de moneda configurado en los ajustes de sistema.
     */
    function format_currency($amount, int $decimals = 2): string
    {
        $symbol = app_setting('currency_symbol', 'L.');

        return $symbol.' '.number_format((float) $amount, $decimals, '.', ',');
    }
}

if (! function_exists('media_url')) {
    /**
     * Helper global para resolver URLs públicas de fotos y archivos subidos.
     * Compatible con archivos en public/ y registros previos en storage/app/public/.
     */
    function media_url(?string $path): string
    {
        return app(MediaService::class)->url($path);
    }
}

if (! function_exists('app_favicon_url')) {
    /**
     * Resuelve la URL pública del ícono del sistema para pestañas del navegador (favicon).
     */
    function app_favicon_url(): string
    {
        $candidates = [
            app_setting('app_icon'),
            app_setting('app_logo'),
            'images/logo/pwa-512x512.png',
            'pwa-192x192.png',
            'favicon.ico',
        ];

        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            $clean = ltrim(str_replace('\\', '/', trim($candidate)), '/');
            $publicFullPath = public_path(str_replace('/', DIRECTORY_SEPARATOR, $clean));

            if (file_exists($publicFullPath) && ! is_dir($publicFullPath)) {
                $version = filemtime($publicFullPath);
                $url = asset($clean);

                if ($version !== false) {
                    return $url.'?v='.$version;
                }

                return $url;
            }

            $storageRelative = ltrim(preg_replace('/^storage\//', '', $clean) ?? $clean, '/');
            $storageFullPath = storage_path('app/public/'.str_replace('/', DIRECTORY_SEPARATOR, $storageRelative));

            if (file_exists($storageFullPath) && ! is_dir($storageFullPath)) {
                return media_url($clean);
            }
        }

        return asset('favicon.ico');
    }
}
