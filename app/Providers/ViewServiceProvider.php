<?php

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
            'pages.auth.*',
        ], function ($view) {
            $globalSettings = [
                'app_name' => app_setting('app_name'),
                'app_logo' => app_setting('app_logo'),
                'app_icon' => app_setting('app_icon'),
                'login_logo' => app_setting('login_logo'),
                'login_background' => app_setting('login_background'),
                'sidebar_display_style' => app_setting('sidebar_display_style'),
            ];

            // Asignar variables globales estándar
            $view->with('globalAppName', $globalSettings['app_name'] ?? config('app.name'));
            $view->with('globalAppLogo', $globalSettings['app_logo'] ?? null);
            $view->with('globalAppIcon', $globalSettings['app_icon'] ?? null);
            $view->with('globalLoginLogo', $globalSettings['login_logo'] ?? null);
            $view->with('globalLoginBackground', $globalSettings['login_background'] ?? null);
            $view->with('globalSidebarStyle', $globalSettings['sidebar_display_style'] ?? 'full');
        });
    }
}
