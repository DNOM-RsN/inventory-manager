<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplySettings
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $timezone = \App\Models\AppSetting::where('key', 'timezone')->value('value');
            if ($timezone) {
                config(['app.timezone' => $timezone]);
                date_default_timezone_set($timezone);
            }

            $appName = \App\Models\AppSetting::where('key', 'app_name')->value('value');
            if ($appName) {
                config(['app.name' => $appName]);
            }
        } catch (\Exception $e) {
            // Silently fail if DB is not ready
        }

        return $next($request);
    }
}
