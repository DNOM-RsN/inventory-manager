<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para prevenir el almacenamiento en caché del historial del navegador.
 * Esto asegura que al cerrar sesión, si el usuario presiona "Atrás",
 * el navegador se vea forzado a solicitar la página de nuevo (la cual fallará por falta de sesión).
 */
class PreventBackHistory
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Añadir cabeceras para prevenir caché (usamos headers->set para compatibilidad con StreamedResponse)
        $response->headers->set('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', 'Sun, 02 Jan 1990 00:00:00 GMT');

        return $response;
    }
}
