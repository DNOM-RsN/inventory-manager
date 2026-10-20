<?php

use App\Models\DistributionPoint;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    Gate::define('distribution_points.view', function (User $user) {
        return $user->isAdmin() || $user->hasPermission('distribution_points.view');
    });
    Gate::define('distribution_points.create', function (User $user) {
        return $user->isAdmin() || $user->hasPermission('distribution_points.create');
    });
    Gate::define('distribution_points.edit', function (User $user) {
        return $user->isAdmin() || $user->hasPermission('distribution_points.edit');
    });
    Gate::define('distribution_points.delete', function (User $user) {
        return $user->isAdmin() || $user->hasPermission('distribution_points.delete');
    });
    Gate::define('distribution_points.view_materials', function (User $user) {
        return $user->isAdmin() || $user->hasPermission('distribution_points.view_materials');
    });
});

function createPointUserWithPermission(string $permissionSlug, array $userAttributes = []): User
{
    $role = Role::firstOrCreate(['name' => 'Operator']);
    $permission = Permission::firstOrCreate(['slug' => $permissionSlug], ['name' => $permissionSlug]);
    $role->permissions()->syncWithoutDetaching([$permission->id]);
    RolePermissionCacheService::rebuild($role);

    return User::factory()->create(array_merge([
        'role_id' => $role->id,
    ], $userAttributes));
}

function createPointAdminUser(array $userAttributes = []): User
{
    $role = Role::firstOrCreate(['name' => 'Admin']);

    return User::factory()->create(array_merge([
        'role_id' => $role->id,
        'is_all_locations' => true,
    ], $userAttributes));
}

test('guest is redirected to login when accessing distribution points', function () {
    $this->get('/inventory/distribution-points')
        ->assertRedirect(route('login'));
});

test('route /distribution-points redirects to /inventory/distribution-points', function () {
    $admin = createPointAdminUser();

    $this->actingAs($admin)
        ->get('/distribution-points')
        ->assertRedirect('/inventory/distribution-points');
});

test('user without distribution_points.view permission gets 403 on index', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/inventory/distribution-points')
        ->assertForbidden();
});

test('user without distribution_points.create permission gets 403 on create and store', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/inventory/distribution-points/create')
        ->assertForbidden();

    $this->actingAs($user)
        ->post('/inventory/distribution-points', [
            'name' => 'Sucursal Norte',
            'type' => 'Taller',
            'address' => 'Barrio Guamilito',
        ])
        ->assertForbidden();
});

test('user with distribution_points.create permission can store a new point', function () {
    $user = createPointUserWithPermission('distribution_points.create');

    $this->actingAs($user)
        ->post('/inventory/distribution-points', [
            'name' => 'Sucursal San Pedro',
            'type' => 'Dealer',
            'address' => 'Boulevard Morazán',
            'contact_name' => 'Juan Pérez',
            'contact_phone' => '9988-7766',
        ])
        ->assertRedirect(route('distribution-points.index'));

    $this->assertDatabaseHas('distribution_points', [
        'name' => 'Sucursal San Pedro',
        'type' => 'Dealer',
    ]);
});

test('admin user can view distribution points index and api data', function () {
    $admin = createPointAdminUser();
    $point = DistributionPoint::factory()->create(['name' => 'Punto Central']);

    $this->actingAs($admin)
        ->get('/inventory/distribution-points')
        ->assertSuccessful()
        ->assertSee('Catálogo de');

    $this->actingAs($admin)
        ->get(route('api.distribution-points.data'))
        ->assertSuccessful()
        ->assertJsonFragment(['name_html' => '<span class="text-sm font-black text-gray-900 dark:text-white">Punto Central</span>']);
});
