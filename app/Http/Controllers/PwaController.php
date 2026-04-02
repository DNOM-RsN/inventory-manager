<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Response;

class PwaController extends Controller
{
    // Manifest PWA
    public function manifest(): Response
    {
        $settings = [
            'app_name' => app_setting('app_name'),
            'app_logo' => app_setting('app_logo'),
            'app_icon' => app_setting('app_icon'),
        ];

        $appName = $settings['app_name'] ?? config('app.name');

        // Usar el icono de sistema (cuadrado) para todas las tallas del manifiesto PWA
        $appIcon = $settings['app_icon'] ?? ($settings['app_logo'] ?? 'favicon.ico');
        $iconUrl = str_starts_with($appIcon, 'http') ? $appIcon : asset($appIcon);

        $manifest = [
            'id' => '/',
            'name' => $appName,
            'short_name' => substr($appName, 0, 19),
            'description' => 'Sistema de Gestión de Inventarios y GPS',
            'theme_color' => '#3b82f6', // Brand Blue
            'background_color' => '#ffffff',
            'display' => 'standalone',
            'scope' => '/',
            'start_url' => '/',
            'lang' => 'es',
            'orientation' => 'portrait',
            'icons' => [
                [
                    'src' => $iconUrl,
                    'sizes' => '192x192',
                    'type' => $this->getMimeType($appIcon),
                    'purpose' => 'any',
                ],
                [
                    'src' => $iconUrl,
                    'sizes' => '512x512',
                    'type' => $this->getMimeType($appIcon),
                    'purpose' => 'any',
                ],
                [
                    'src' => $iconUrl,
                    'sizes' => '512x512',
                    'type' => $this->getMimeType($appIcon),
                    'purpose' => 'maskable',
                ],
            ],
        ];

        return response($manifest)
            ->header('Content-Type', 'application/manifest+json');
    }

    // Helper para detectar el tipo mime desde la ruta.
    private function getMimeType(string $path): string
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);

        return match ($extension) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            default => 'image/png',
        };
    }
}
