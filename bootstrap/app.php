<?php

use App\Http\Middleware\ApplySettings;
use App\Http\Middleware\BotApiToken;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\PreventBackHistory;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: [
            'api/bot/*',
        ]);
        $middleware->append(ApplySettings::class);
        $middleware->alias([
            'prevent-back-history' => PreventBackHistory::class,
            'permission' => CheckPermission::class,
            'bot-api-token' => BotApiToken::class,
        ]);
        $middleware->appendToGroup('web', PreventBackHistory::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Cuando el token CSRF expira (sesión inactiva), redirigir al login
        // en lugar de mostrar la página de error 419.
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.'], 419);
            }

            return redirect()->route('login')
                ->with('error', 'Tu sesión ha expirado por inactividad. Por favor, inicia sesión nuevamente.')
                ->withInput($request->except(['password', '_token']));
        });
    })->create();
