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
        // Bypass de administrador revocado (el seeder ya asigna todos los permisos al Admin)

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('permissions')) {
                // Cache the list of available slugs to avoid a DB query on every request
                $slugs = \Illuminate\Support\Facades\Cache::rememberForever('all_permission_slugs', function () {
                    return \App\Models\Permission::pluck('slug')->toArray();
                });

                foreach ($slugs as $slug) {
                    \Illuminate\Support\Facades\Gate::define($slug, function ($user) use ($slug) {
                        return $user->hasPermission($slug);
                    });
                }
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
