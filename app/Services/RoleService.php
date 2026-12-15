<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    public const SUPER_ADMIN = 'Super Admin';

    /**
     * Never ticked on a role: only the Super Admin has them, through Gate::before.
     * Keeps the keys to accounts, roles and app settings with one person.
     */
    public const SUPER_ADMIN_ONLY_PERMISSIONS = [
        'users.manage',
        'roles.manage',
        'app-settings.manage',
    ];

    /**
     * The permissions the Roles page lets you tick, sorted by name.
     *
     * @return list<string>
     */
    public function assignablePermissions(): array
    {
        return array_values(Permission::query()
            ->whereNotIn('name', self::SUPER_ADMIN_ONLY_PERMISSIONS)
            ->orderBy('name')
            ->pluck('name')
            ->map(fn (mixed $name): string => is_string($name) ? $name : '')
            ->all());
    }

    /**
     * @param  list<string>  $permissions
     */
    public function create(string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($name, $permissions): Role {
            /** @var Role $role */
            $role = Role::create(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);
            $this->forgetCache();

            return $role;
        });
    }

    /**
     * @param  list<string>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): Role
    {
        $this->ensureNotSuperAdmin($role);

        return DB::transaction(function () use ($role, $name, $permissions): Role {
            $role->update(['name' => $name]);
            $role->syncPermissions($permissions);
            $this->forgetCache();

            return $role;
        });
    }

    /**
     * A role that people still have can't be deleted: move them to another role first.
     */
    public function delete(Role $role): void
    {
        $this->ensureNotSuperAdmin($role);

        if ($role->users()->exists()) {
            throw ValidationException::withMessages([
                'role' => "{$role->name} still has people in it. Give them another role first.",
            ]);
        }

        $role->delete();
        $this->forgetCache();
    }

    public function isSuperAdmin(Role $role): bool
    {
        return $role->name === self::SUPER_ADMIN;
    }

    private function ensureNotSuperAdmin(Role $role): void
    {
        abort_if($this->isSuperAdmin($role), 403, 'The Super Admin role cannot be changed.');
    }

    private function forgetCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
