<?php

namespace App\Services;

use App\Enums\AuditEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleService
{
    public const SUPER_ADMIN = 'Super Admin';

    public function __construct(
        private AuditLogService $audit,
        private PermissionRegistrar $registrar,
    ) {}

    /**
     * Every role, for the role dropdown and filter on the Users page.
     *
     * @return list<array{value: string, label: string}>
     */
    public function options(): array
    {
        return array_values(Role::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Role $role): array => ['value' => $role->name, 'label' => $role->name])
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
            $this->audit->recordNow(AuditEvent::Created, $role, newValues: $this->forAudit($name, $permissions));

            return $role;
        });
    }

    /**
     * @param  list<string>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): Role
    {
        $this->ensureNotSuperAdmin($role);

        $old = $this->forAudit($role->name, $this->permissionNames($role));
        $new = $this->forAudit($name, $permissions);

        return DB::transaction(function () use ($role, $name, $permissions, $old, $new): Role {
            $role->update(['name' => $name]);
            $role->syncPermissions($permissions);
            $this->forgetCache();

            $changed = array_filter($new, fn (mixed $value, string $field): bool => $value !== $old[$field], ARRAY_FILTER_USE_BOTH);

            if ($changed !== []) {
                $this->audit->recordNow(AuditEvent::Updated, $role, array_intersect_key($old, $changed), $changed);
            }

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

        DB::transaction(function () use ($role): void {
            $this->audit->recordNow(AuditEvent::Deleted, $role, oldValues: $this->forAudit($role->name, $this->permissionNames($role)));
            $role->delete();
        });

        $this->forgetCache();
    }

    public function isSuperAdmin(Role $role): bool
    {
        return $role->name === self::SUPER_ADMIN;
    }

    /**
     * @return list<string>
     */
    public function permissionNames(Role $role): array
    {
        return array_values($role->permissions
            ->map(fn (Permission $permission): string => $permission->name)
            ->sort()
            ->all());
    }

    /**
     * A role as the audit trail keeps it, with its permissions in one fixed order.
     *
     * @param  list<string>  $permissions
     * @return array{name: string, permissions: list<string>}
     */
    private function forAudit(string $name, array $permissions): array
    {
        sort($permissions);

        return ['name' => $name, 'permissions' => $permissions];
    }

    private function ensureNotSuperAdmin(Role $role): void
    {
        abort_if($this->isSuperAdmin($role), 403, 'The Super Admin role cannot be changed.');
    }

    private function forgetCache(): void
    {
        $this->registrar->forgetCachedPermissions();
    }
}
