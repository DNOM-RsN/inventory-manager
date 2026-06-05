<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

class CheckApiEnabled
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Excluir rutas internas del Bot de WhatsApp para que siempre funcionen
        if ($request->is('api/bot/*')) {
            return $next($request);
        }

        // Obtener configuración desde la caché
        $settings = Cache::rememberForever('app_settings', function () {
            return AppSetting::pluck('value', 'key')->toArray();
        });

        // Por defecto la API está habilitada si no existe el ajuste
        $apiEnabled = ($settings['api_enabled'] ?? '1') === '1';

        if (! $apiEnabled) {
            return response()->json([
                'status' => 'error',
                'message' => 'La API pública se encuentra deshabilitada temporalmente por el Administrador.'
            ], 403);
        }

        return $next($request);
    }
}
