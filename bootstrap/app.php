<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'api/bot/*',
        ]);
        $middleware->append(\App\Http\Middleware\ApplySettings::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\CheckApiEnabled::class);
        $middleware->alias([
            'prevent-back-history' => \App\Http\Middleware\PreventBackHistory::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'bot-api-token' => \App\Http\Middleware\BotApiToken::class,
        ]);
        $middleware->appendToGroup('web', \App\Http\Middleware\PreventBackHistory::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Cuando el token CSRF expira (sesión inactiva), redirigir al login
        // en lugar de mostrar la página de error 419.
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tu sesión ha expirado. Por favor, inicia sesión nuevamente.'], 419);
            }

            return redirect()->route('login')
                ->with('error', 'Tu sesión ha expirado por inactividad. Por favor, inicia sesión nuevamente.')
                ->withInput($request->except(['password', '_token']));
        });
    })->create();
