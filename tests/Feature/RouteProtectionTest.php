<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionCacheService;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Seed basic permissions needed for the test
    Permission::updateOrCreate(['slug' => 'gps_batches.view'], ['name' => 'View Batches', 'module' => 'gps_batches']);
    Permission::updateOrCreate(['slug' => 'gps_batches.create'], ['name' => 'Create Batches', 'module' => 'gps_batches']);
    Permission::updateOrCreate(['slug' => 'gps_devices.view'], ['name' => 'View Devices', 'module' => 'gps_devices']);

    $this->role = Role::create(['name' => 'Test Role '.uniqid()]);
    $this->user = User::factory()->create(['role_id' => $this->role->id]);
});

test('unauthorized user cannot access gps-batches/create', function () {
    // Role has no permissions yet
    RolePermissionCacheService::rebuild($this->role);

    actingAs($this->user)
        ->get(route('gps-batches.create'))
        ->assertStatus(403);
});

test('authorized user can access gps-batches/create', function () {
    // Assign all required permissions (due to nested groups in web.php)
    $perms = Permission::whereIn('slug', ['gps_devices.view', 'gps_batches.view', 'gps_batches.create'])->pluck('id');
    $this->role->permissions()->sync($perms);
    RolePermissionCacheService::rebuild($this->role);

    actingAs($this->user)
        ->get(route('gps-batches.create'))
        ->assertStatus(200);
});

test('permission revocation is immediate due to cache rebuild', function () {
    // 1. Assign permissions
    $perms = Permission::whereIn('slug', ['gps_devices.view', 'gps_batches.view', 'gps_batches.create'])->pluck('id');
    $this->role->permissions()->sync($perms);
    RolePermissionCacheService::rebuild($this->role);

    // 2. Verify access works
    actingAs($this->user)
        ->get(route('gps-batches.create'))
        ->assertStatus(200);

    // 3. Revoke ONLY the create permission
    $perms = Permission::whereIn('slug', ['gps_devices.view', 'gps_batches.view'])->pluck('id');
    $this->role->permissions()->sync($perms);
    RolePermissionCacheService::rebuild($this->role);

    // 4. Verify access is now denied
    actingAs($this->user->fresh())
        ->get(route('gps-batches.create'))
        ->assertStatus(403);
});
