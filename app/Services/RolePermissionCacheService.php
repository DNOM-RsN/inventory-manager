<?php

namespace App\Services;

use App\Models\Role;
use App\Models\RolePermissionCache;
use Illuminate\Support\Facades\Log;

class RolePermissionCacheService
{
    /**
     * Rebuild the permission cache for a single role.
     */
    public static function rebuild(Role $role): void
    {
        try {
            // Always reload permissions to ensure we have the latest synced data
            $role->load('permissions');

            $slugs = $role->permissions->pluck('slug')->values()->toArray();

            // Generate checksum to detect if changes actually happened
            $checksum = md5(json_encode($slugs));

            RolePermissionCache::updateOrCreate(
                ['role_id' => $role->id],
                [
                    'permission_slugs' => $slugs,
                    'checksum' => $checksum,
                    'cached_at' => now(),
                ]
            );
        } catch (\Exception $e) {
            Log::error('Failed to rebuild role permission cache: '.$e->getMessage(), ['role_id' => $role->id]);
        }
    }

    /**
     * Get slugs for a role ID directly from cache table.
     */
    public static function getSlugs(int $roleId): array
    {
        $cache = RolePermissionCache::where('role_id', $roleId)->first();

        // Fallback or handle if cache missing
        if (! $cache) {
            // Unlikely to happen if we manage cache correctly, but as a safety measure
            $role = Role::with('permissions')->find($roleId);
            if ($role) {
                self::rebuild($role);

                return $role->permissions->pluck('slug')->toArray();
            }

            return [];
        }

        return $cache->permission_slugs ?? [];
    }

    /**
     * Rebuild cache for all roles (useful after seeder).
     */
    public static function rebuildAll(): void
    {
        $roles = Role::with('permissions')->get();
        foreach ($roles as $role) {
            self::rebuild($role);
        }
    }
}
