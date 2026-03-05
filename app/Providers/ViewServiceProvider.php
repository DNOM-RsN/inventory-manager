<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use App\Models\AppSetting;

class ViewServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Compartir Settings Básicos de la Entorno App con todo el ecosistema de Vistas
        // Utilizando Cache (24 horas) para no abusar de la DB cada vez que cargue un layout global.
        View::composer([
            'layouts.app',
            'layouts.app-header',
            'layouts.sidebar',
            'layouts.fullscreen-layout',
            'components.common.preloader',
            'pages.inventory.distributions.print',
            'pages.auth.*'
        ], function ($view) {
            $globalSettings = Cache::remember('global_app_settings', 60 * 60 * 24, function () {
                return AppSetting::whereIn('key', [
                    'app_name',
                    'app_logo',
                    'login_logo',
                    'login_background',
                    'sidebar_display_style'
                ])->pluck('value', 'key');
            });

            // Asignar variables globales estándar
            $view->with('globalAppName', $globalSettings['app_name'] ?? config('app.name'));
            $view->with('globalAppLogo', $globalSettings['app_logo'] ?? null);
            $view->with('globalLoginLogo', $globalSettings['login_logo'] ?? null);
            $view->with('globalLoginBackground', $globalSettings['login_background'] ?? null);
            $view->with('globalSidebarStyle', $globalSettings['sidebar_display_style'] ?? 'full');
        });
    }
}
