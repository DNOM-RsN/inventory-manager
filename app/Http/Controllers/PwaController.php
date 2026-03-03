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
        $appLogo = $settings['app_logo'] ?? 'pwa-192x192.png';
        $appIcon = $settings['app_icon'] ?? ($settings['app_logo'] ?? 'pwa-512x512.png');

        $manifest = [
            'id' => '/',
            'name' => $appName,
            'short_name' => substr($appName, 0, 12),
            'description' => 'Sistema de Gestión de Inventarios y GPS',
            'theme_color' => '#ffffff',
            'background_color' => '#ffffff',
            'display' => 'standalone',
            'scope' => '/',
            'start_url' => '/',
            'lang' => 'es',
            'orientation' => 'portrait',
            'icons' => [
                [
                    'src' => asset($appLogo),
                    'sizes' => '192x192',
                    'type' => $this->getMimeType($appLogo),
                    'purpose' => 'any maskable'
                ],
                [
                    'src' => asset($appIcon),
                    'sizes' => '512x512',
                    'type' => $this->getMimeType($appIcon),
                    'purpose' => 'any maskable'
                ],
            ],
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
