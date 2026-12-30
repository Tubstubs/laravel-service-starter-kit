<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Auth\Access\Response;

/**
 * Rules about one user account that a permission alone cannot express. They bind the Super Admin
 * too: Gate::before steps aside for a check about another account (see AppServiceProvider).
 */
class UserPolicy
{
    /**
     * Whether $user may give $target another role. Needs users.manage, and never on their own
     * account or on the last Super Admin, so nobody locks the admin out.
     */
    public function changeRole(User $user, User $target): Response
    {
        return $this->guard($user, $target, 'You cannot change your own role. Ask another Super Admin to do it.');
    }

    /**
     * Whether $user may deactivate $target. Same guard as a role change.
     */
    public function deactivate(User $user, User $target): Response
    {
        return $this->guard($user, $target, 'You cannot deactivate your own account. Ask another Super Admin to do it.');
    }

    private function guard(User $user, User $target, string $ownAccount): Response
    {
        return match (true) {
            ! $user->can(Permission::UsersManage) => Response::deny(),
            $user->is($target) => Response::deny($ownAccount),
            $this->isLastActiveSuperAdmin($target) => Response::deny('This is the only Super Admin. Make someone else a Super Admin first.'),
            default => Response::allow(),
        };
    }

    private function isLastActiveSuperAdmin(User $target): bool
    {
        if (! $target->is_active || ! $target->hasRole(RoleService::SUPER_ADMIN)) {
            return false;
        }

        return User::role(RoleService::SUPER_ADMIN)->active()->whereKeyNot($target->id)->doesntExist();
    }
}
