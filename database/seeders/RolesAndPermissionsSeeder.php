<?php

namespace Database\Seeders;

use App\Services\RoleService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Module permissions: `<module>.<action>` in kebab-case. Add one per new module.
        $permissions = [
            'categories.view',
            'categories.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        // Not given to any role: the Super Admin passes every check through Gate::before.
        foreach (RoleService::SUPER_ADMIN_ONLY_PERMISSIONS as $permission) {
            Permission::findOrCreate($permission);
        }

        Role::findOrCreate(RoleService::SUPER_ADMIN);

        // An example role. Rename it, or add more on the Roles page or here.
        Role::findOrCreate('Staff')->syncPermissions($permissions);
    }
}
