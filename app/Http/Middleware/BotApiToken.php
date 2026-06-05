<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class BotApiToken
{
    /**
     * Protege las rutas del bot exigiendo un Bearer Token secreto.
     * El token se configura en .env bajo la clave BOT_API_TOKEN.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $secret = trim((string) config('services.bot.api_token'));

        // Si no hay token configurado, la ruta queda bloqueada por defecto
        if (empty($secret)) {
            return response()->json(['message' => 'Bot API no configurada.'], 503);
        }

        $provided = $request->bearerToken();

        if (! hash_equals($secret, (string) $provided)) {
            return response()->json(['message' => 'Token inválido.'], 401);
        }

        return $next($request);
    }
}
