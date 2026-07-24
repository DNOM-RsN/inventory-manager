<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_contains(request()->getHost(), 'tunnelmole') || request()->header('x-forwarded-proto') === 'https') {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Bypass de administrador revocado (el seeder ya asigna todos los permisos al Admin)

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('permissions')) {
                // Definir un gate dinámico para cualquier slug de permiso (formato modulo.accion)
                /*
                \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
                    if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                        return true;
                    }
                });
                */

                // Registrar gates para slugs conocidos (esto ayuda con el autocompletado y validación de can())
                $slugs = \Illuminate\Support\Facades\Cache::remember('all_permission_slugs', 3600, function () {
                    return \App\Models\Permission::pluck('slug')->toArray();
                });

                foreach ($slugs as $slug) {
                    \Illuminate\Support\Facades\Gate::define($slug, function ($user) use ($slug) {
                        return $user->hasPermission($slug);
                    });
                }

                // Fallback para permisos nuevos creados en runtime (ej. en tests)
                \Illuminate\Support\Facades\Gate::after(function ($user, $ability, $result) {
                    if ($result === null && is_string($ability) && str_contains($ability, '.')) {
                        return $user->hasPermission($ability);
                    }
                });

                \Illuminate\Support\Facades\Gate::guessPolicyNamesUsing(function ($modelClass) {
                    return 'App\\Policies\\'.class_basename($modelClass).'Policy';
                });
            }
        } catch (\Exception $e) {
            // Log or ignore during migration issues
        }

        // Register Audit Observers
        \App\Models\User::observe(\App\Observers\AuditObserver::class);
        \App\Models\AppSetting::observe(\App\Observers\AuditObserver::class);
        \App\Models\SimCard::observe(\App\Observers\AuditObserver::class);
        \App\Models\GpsDevice::observe(\App\Observers\AuditObserver::class);
        \App\Models\Material::observe(\App\Observers\AuditObserver::class);
        \App\Models\Distribution::observe(\App\Observers\AuditObserver::class);
        \App\Models\DistributionDrop::observe(\App\Observers\AuditObserver::class);
        \App\Models\DistributionReturn::observe(\App\Observers\AuditObserver::class);
        \App\Models\Ticket::observe(\App\Observers\AuditObserver::class);
        \App\Models\TicketMessage::observe(\App\Observers\AuditObserver::class);
        \App\Models\SimCardBatch::observe(\App\Observers\AuditObserver::class);
        \App\Models\GpsBatch::observe(\App\Observers\AuditObserver::class);
        \App\Models\MaterialBatch::observe(\App\Observers\AuditObserver::class);
        \App\Models\Warehouse::observe(\App\Observers\AuditObserver::class);
        \App\Models\Role::observe(\App\Observers\AuditObserver::class);
        \App\Models\Permission::observe(\App\Observers\AuditObserver::class);
        \App\Models\Client::observe(\App\Observers\AuditObserver::class);
        \App\Models\ClientContract::observe(\App\Observers\AuditObserver::class);
        \App\Models\ContractType::observe(\App\Observers\AuditObserver::class);
        \App\Models\DistributionPoint::observe(\App\Observers\AuditObserver::class);
        \App\Models\Sale::observe(\App\Observers\AuditObserver::class);
    }
}
