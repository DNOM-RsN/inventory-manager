<?php

namespace App\Providers;

use App\Models\AppSetting;
use App\Models\Client;
use App\Models\ClientContract;
use App\Models\ContractType;
use App\Models\Distribution;
use App\Models\DistributionDrop;
use App\Models\DistributionPoint;
use App\Models\DistributionReturn;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\Material;
use App\Models\MaterialBatch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Sale;
use App\Models\SimCard;
use App\Models\SimCardBatch;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Models\Warehouse;
use App\Observers\AuditObserver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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
            URL::forceScheme('https');
        }

        // Bypass de administrador revocado (el seeder ya asigna todos los permisos al Admin)

        try {
            if (Schema::hasTable('permissions')) {
                // Definir un gate dinámico para cualquier slug de permiso (formato modulo.accion)
                /*
                \Illuminate\Support\Facades\Gate::before(function ($user, $ability) {
                    if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                        return true;
                    }
                });
                */

                // Registrar gates para slugs conocidos (esto ayuda con el autocompletado y validación de can())
                $slugs = Cache::remember('all_permission_slugs', 3600, function () {
                    return Permission::pluck('slug')->toArray();
                });

                foreach ($slugs as $slug) {
                    Gate::define($slug, function ($user) use ($slug) {
                        return $user->hasPermission($slug);
                    });
                }

                // Fallback para permisos nuevos creados en runtime (ej. en tests)
                Gate::after(function ($user, $ability, $result) {
                    if ($result === null && is_string($ability) && str_contains($ability, '.')) {
                        return $user->hasPermission($ability);
                    }
                });

                Gate::guessPolicyNamesUsing(function ($modelClass) {
                    return 'App\\Policies\\'.class_basename($modelClass).'Policy';
                });
            }
        } catch (\Exception $e) {
            // Log or ignore during migration issues
        }

        // Register Audit Observers
        User::observe(AuditObserver::class);
        AppSetting::observe(AuditObserver::class);
        SimCard::observe(AuditObserver::class);
        GpsDevice::observe(AuditObserver::class);
        Material::observe(AuditObserver::class);
        Distribution::observe(AuditObserver::class);
        DistributionDrop::observe(AuditObserver::class);
        DistributionReturn::observe(AuditObserver::class);
        Ticket::observe(AuditObserver::class);
        TicketMessage::observe(AuditObserver::class);
        SimCardBatch::observe(AuditObserver::class);
        GpsBatch::observe(AuditObserver::class);
        MaterialBatch::observe(AuditObserver::class);
        Warehouse::observe(AuditObserver::class);
        Role::observe(AuditObserver::class);
        Permission::observe(AuditObserver::class);
        Client::observe(AuditObserver::class);
        ClientContract::observe(AuditObserver::class);
        ContractType::observe(AuditObserver::class);
        DistributionPoint::observe(AuditObserver::class);
        Sale::observe(AuditObserver::class);
    }
}
