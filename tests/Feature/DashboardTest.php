<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\RolePermissionCacheService;

beforeEach(function () {
    // Seed basic permissions needed for the test
    Permission::updateOrCreate(['slug' => 'inventory.view'], ['name' => 'View Inventory', 'module' => 'inventory']);
    \Illuminate\Support\Facades\Cache::forget('all_permission_slugs');

    $this->role = Role::create(['name' => 'Test Role '.uniqid()]);
    $this->role->permissions()->sync(Permission::where('slug', 'inventory.view')->pluck('id'));
    RolePermissionCacheService::rebuild($this->role);

    $this->user = User::factory()->create(['role_id' => $this->role->id]);
});

it('permite a un usuario con permiso ver el dashboard y carga la metrica de gpsProgrammed', function () {
    // Clear cache to make sure we hit the DB
    \Illuminate\Support\Facades\Cache::forget('dashboard.metrics');

    $response = $this->actingAs($this->user)->get(route('dashboard'));

    $response->assertSuccessful();
    $response->assertViewHas('gpsProgrammed');

    $gpsProgrammed = $response->viewData('gpsProgrammed');
    expect($gpsProgrammed)->toBeInt();
});
