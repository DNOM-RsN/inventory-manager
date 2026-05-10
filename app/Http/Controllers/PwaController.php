<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class PwaController extends Controller
{
    /**
     * Genera el manifiesto PWA dinámicamente usando la configuración del sistema.
     * El icono siempre apunta a /app-logo para evitar 403 en rutas de storage.
     */
    public function manifest(): Response|\Illuminate\Http\JsonResponse
    {
        try {
            $appName = (string) (app_setting('app_name') ?? config('app.name', 'Inventory App'));
            
            // Fallback to url() in case the route isn't registered yet in production cache
            $iconUrl = url('/app-logo');

            $manifest = [
                'id' => '/',
                'name' => $appName,
                'short_name' => substr($appName, 0, 19),
                'description' => 'Sistema de Gestión de Inventarios y GPS',
                'theme_color' => '#3b82f6',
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
                        'type' => 'image/png',
                        'purpose' => 'any',
                    ],
                    [
                        'src' => $iconUrl,
                        'sizes' => '512x512',
                        'type' => 'image/png',
                        'purpose' => 'any',
                    ],
                    [
                        'src' => $iconUrl,
                        'sizes' => '512x512',
                        'type' => 'image/png',
                        'purpose' => 'maskable',
                    ],
                ],
            ];

            return response($manifest)
                ->header('Content-Type', 'application/manifest+json');
                
        } catch (\Exception $e) {
            \Log::error('Manifest Error: ' . $e->getMessage());
            return response()->json([
                'name' => 'Inventory',
                'short_name' => 'Inventory',
                'start_url' => '/',
                'display' => 'standalone'
            ])->header('Content-Type', 'application/manifest+json');
        }
    }

    /**
     * Sirve el logo/icono de la app de forma pública.
     * Resuelve la ruta desde public/images/logos/ (estructura actual)
     * o desde storage/public/ (estructura legada de producción).
     * Devuelve siempre una imagen PNG válida, nunca un 403 o 404.
     */
    public function serveLogo(): \Illuminate\Http\Response
    {
        // 1. Intentar con la estructura actual: public/images/logos/
        $appIcon = app_setting('app_icon') ?? app_setting('app_logo');

        if ($appIcon) {
            // Ruta relativa tipo "images/logos/app_icon.png"
            $publicPath = public_path($appIcon);
            if (file_exists($publicPath)) {
                return $this->imageResponse(file_get_contents($publicPath), $appIcon);
            }

            // Ruta relativa tipo "storage/settings/xxx.png" (legada de producción)
            $storagePath = storage_path('app/public/'.ltrim(str_replace('storage/', '', $appIcon), '/'));
            if (file_exists($storagePath)) {
                return $this->imageResponse(file_get_contents($storagePath), $appIcon);
            }

            // Intentar directamente con Storage::disk('public')
            $diskPath = ltrim($appIcon, 'storage/');
            if (Storage::disk('public')->exists($diskPath)) {
                return $this->imageResponse(Storage::disk('public')->get($diskPath), $appIcon);
            }
        }

        // 2. Fallback: favicon de la aplicación
        $favicon = public_path('favicon.ico');
        if (file_exists($favicon)) {
            return response(file_get_contents($favicon), 200)
                ->header('Content-Type', 'image/x-icon')
                ->header('Cache-Control', 'public, max-age=86400');
        }

        // 3. Último recurso: imagen PNG transparente 1x1
        $empty = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return response($empty, 200)
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'public, max-age=86400');
    }

    /**
     * Crea una respuesta de imagen con los headers correctos.
     */
    private function imageResponse(string $contents, string $path): \Illuminate\Http\Response
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($extension) {
            'jpg', 'jpeg' => 'image/jpeg',
            'svg' => 'image/svg+xml',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            default => 'image/png',
        };

        return response($contents, 200)
            ->header('Content-Type', $mime)
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
