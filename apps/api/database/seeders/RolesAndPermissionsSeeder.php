<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionEnum;
use App\Enums\PlatformRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Crée les rôles et permissions de la plateforme.
 * Idempotent : peut être relancé sans créer de doublons.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    private const GUARD = 'web';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionEnum::cases() as $permission) {
            Permission::findOrCreate($permission->value, self::GUARD);
        }

        foreach (PlatformRole::cases() as $role) {
            Role::findOrCreate($role->value, self::GUARD);
        }

        foreach (PermissionEnum::matrix() as $roleName => $permissions) {
            Role::findByName($roleName, self::GUARD)->syncPermissions(
                array_map(fn (PermissionEnum $permission) => $permission->value, $permissions)
            );
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
