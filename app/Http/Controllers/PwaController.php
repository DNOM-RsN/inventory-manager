<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Response;

class PwaController extends Controller
{
    /**
     * Generate a dynamic PWA manifest.
     */
    public function manifest(): Response
    {
        $settings = AppSetting::whereIn('key', [
            'app_name',
            'app_logo',
            'app_icon',
        ])->pluck('value', 'key');

        $appName = $settings['app_name'] ?? config('app.name');

        // Determinar logos y asegurar rutas absolutas si es necesario
        $appLogo = $settings['app_logo'] ?? 'pwa-192x192.png';
        $appIcon = $settings['app_icon'] ?? ($settings['app_logo'] ?? 'pwa-512x512.png');

        $logoUrl = str_starts_with($appLogo, 'http') ? $appLogo : asset($appLogo);
        $iconUrl = str_starts_with($appIcon, 'http') ? $appIcon : asset($appIcon);

        $manifest = [
            'id' => '/',
            'name' => $appName,
            'short_name' => substr($appName, 0, 12),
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
                    'src' => $logoUrl,
                    'sizes' => '192x192',
                    'type' => $this->getMimeType($appLogo),
                    'purpose' => 'any'
                ],
                [
                    'src' => $iconUrl,
                    'sizes' => '512x512',
                    'type' => $this->getMimeType($appIcon),
                    'purpose' => 'any'
                ],
                [
                    'src' => $iconUrl,
                    'sizes' => '512x512',
                    'type' => $this->getMimeType($appIcon),
                    'purpose' => 'maskable'
                ],
            ],
            'screenshots' => [
                [
                    'src' => asset('images/docs/dashboard.png'),
                    'sizes' => '1280x720',
                    'type' => 'image/png',
                    'form_factor' => 'wide',
                    'label' => 'Panel Principal'
                ],
                [
                    'src' => asset('images/docs/inventory-stock.png'),
                    'sizes' => '1280x720',
                    'type' => 'image/png',
                    'label' => 'Control de Stock'
                ],
                [
                    'src' => asset('images/docs/gps-programming.png'),
                    'sizes' => '1280x720',
                    'type' => 'image/png',
                    'label' => 'Programación de Equipos'
                ],
            ]
        ];

        return response($manifest)
            ->header('Content-Type', 'application/manifest+json');
    }

    /**
     * Helper to detect mime type from path.
     */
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
