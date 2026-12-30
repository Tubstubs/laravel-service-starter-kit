<?php

namespace Database\Seeders;

use App\Enums\Permission;
use App\Services\RoleService;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permission::cases() as $permission) {
            PermissionModel::findOrCreate($permission->value);
        }

        // Has no permissions of its own: it passes every check through Gate::before.
        Role::findOrCreate(RoleService::SUPER_ADMIN);

        // An example role. Rename it, or add more on the Roles page or here. Permissions are only set when
        // the role is new, so running the seeder again keeps what was changed on the Roles page.
        $staff = Role::findOrCreate('Staff');

        if ($staff->wasRecentlyCreated) {
            $staff->syncPermissions([Permission::CategoriesView, Permission::CategoriesManage, Permission::ListsExport]);
        }
    }
}
