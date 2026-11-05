<?php

use App\Models\Distribution;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;

uses(RefreshDatabase::class);

beforeEach(function () {
    Gate::define('distributions.view', function (User $user) {
        return $user->isAdmin() || $user->hasPermission('distributions.view');
    });
});

function createUserWithDistributionPermission(array $userAttributes = []): User
{
    $role = Role::firstOrCreate(['name' => 'Operator']);
    $permission = Permission::firstOrCreate(['slug' => 'distributions.view'], ['name' => 'Ver Distribuciones']);
    $role->permissions()->syncWithoutDetaching([$permission->id]);
    RolePermissionCacheService::rebuild($role);

    return User::factory()->create(array_merge([
        'role_id' => $role->id,
    ], $userAttributes));
}

function createAdminUser(array $userAttributes = []): User
{
    $role = Role::firstOrCreate(['name' => 'Admin']);

    return User::factory()->create(array_merge([
        'role_id' => $role->id,
        'is_all_locations' => true,
    ], $userAttributes));
}

test('guest is redirected to login when accessing print manifest', function () {
    $distribution = Distribution::factory()->create();

    $this->get(route('inventory.distributions.print', $distribution))
        ->assertRedirect(route('login'));
});

test('user without distributions.view permission gets 403 on print manifest', function () {
    $user = User::factory()->create();
    $distribution = Distribution::factory()->create();

    $this->actingAs($user)
        ->get(route('inventory.distributions.print', $distribution))
        ->assertForbidden();
});

test('issuer can access the print manifest of their own distribution', function () {
    $issuer = createUserWithDistributionPermission();
    $recipient = User::factory()->create();

    $distribution = Distribution::factory()->create([
        'user_id' => $issuer->id,
        'recipient_id' => $recipient->id,
    ]);

    $this->actingAs($issuer)
        ->get(route('inventory.distributions.print', $distribution))
        ->assertSuccessful()
        ->assertSee($distribution->recipient->name);
});

test('recipient can access the print manifest of their assigned distribution', function () {
    $issuer = User::factory()->create();
    $recipient = createUserWithDistributionPermission();

    $distribution = Distribution::factory()->create([
        'user_id' => $issuer->id,
        'recipient_id' => $recipient->id,
    ]);

    $this->actingAs($recipient)
        ->get(route('inventory.distributions.print', $distribution))
        ->assertSuccessful()
        ->assertSee($distribution->issuer->name);
});

test('admin user can access any distribution print manifest', function () {
    $admin = createAdminUser();
    $distribution = Distribution::factory()->create();

    $this->actingAs($admin)
        ->get(route('inventory.distributions.print', $distribution))
        ->assertSuccessful();
});

test('print manifest renders correct logo, guide number and receiver signature', function () {
    $issuer = createUserWithDistributionPermission();
    $distribution = Distribution::factory()->create(['user_id' => $issuer->id]);

    $guideNumber = str_pad($distribution->id, 6, '0', STR_PAD_LEFT);

    $this->actingAs($issuer)
        ->get(route('inventory.distributions.print', $distribution))
        ->assertSuccessful()
        ->assertSee("Despacho #{$guideNumber}")
        ->assertSee('images/logo/pwa-512x512.png')
        ->assertSee('Recibido Conforme (Encargado)');
});

test('print manifest renders both ORIGINAL and COPIA sheets with receiver signature and contact info', function () {
    $issuer = createUserWithDistributionPermission();
    $distribution = Distribution::factory()->create(['user_id' => $issuer->id]);

    $this->actingAs($issuer)
        ->get(route('inventory.distributions.print', $distribution))
        ->assertSuccessful()
        ->assertSee('ORIGINAL')
        ->assertSee('COPIA')
        ->assertSee('Recibido Conforme (Encargado)')
        ->assertSee('Recibido Conforme (Copia Receptor)')
        ->assertSee('ORIGINAL — Firmado por el encargado receptor')
        ->assertSee('COPIA — Ejemplar entregado al punto receptor');
});

test('user can export distribution items as excel file', function () {
    $issuer = createUserWithDistributionPermission();
    $distribution = Distribution::factory()->create(['user_id' => $issuer->id]);

    $response = $this->actingAs($issuer)
        ->get(route('inventory.distributions.export-excel', $distribution));

    $response->assertSuccessful();
    $guideNumber = str_pad($distribution->id, 6, '0', STR_PAD_LEFT);
    expect($response->headers->get('content-disposition'))->toContain("Despacho_{$guideNumber}");
});
