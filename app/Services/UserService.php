<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UserService
{
    public function __construct(
        private AuditLogService $audit,
        private SessionService $sessions,
    ) {}

    /**
     * Create a Super Admin account. Used by app:create-super-admin.
     */
    public function createSuperAdmin(string $name, string $username, ?string $email, string $password): User
    {
        return DB::transaction(function () use ($name, $username, $email, $password): User {
            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
            ]);

            $user->assignRole(Role::findOrCreate(RoleService::SUPER_ADMIN));
            $this->audit->recordSaved(AuditEvent::Created, $user, 'Super Admin account added from the server.');

            return $user;
        });
    }

    /**
     * The Super Admin adds an account. The password is the one they hand over in person.
     *
     * @param  array{name: string, username: string, email: string|null}  $details
     */
    public function createUser(array $details, string $role, string $password, User $createdBy, Request $request): User
    {
        return DB::transaction(function () use ($details, $role, $password, $createdBy, $request): User {
            $user = User::create([
                ...$details,
                'password' => $password,
                'created_by' => $createdBy->id,
                'updated_by' => $createdBy->id,
            ]);

            $user->assignRole($role);

            $this->audit->record(
                AuditEvent::Created,
                $user,
                $request,
                actor: $createdBy,
                newValues: [...array_filter($details, fn (?string $value): bool => $value !== null), 'roles' => [$role]],
                reason: 'Account added.',
            );

            return $user;
        });
    }

    /**
     * The Super Admin corrects a user's name, username or email. Only the fields that changed go to
     * the audit trail; nothing is logged when nothing changed.
     *
     * @param  array{name: string, username: string, email: string|null}  $details
     */
    public function updateDetails(User $user, array $details, User $changedBy, Request $request): void
    {
        $user->fill($details);

        if (! $user->isDirty()) {
            return;
        }

        $changed = array_flip(array_keys($user->getDirty()));
        $oldValues = array_intersect_key($user->getOriginal(), $changed);
        $newValues = array_intersect_key($user->getAttributes(), $changed);

        DB::transaction(function () use ($user, $changedBy, $request, $oldValues, $newValues): void {
            $user->forceFill(['updated_by' => $changedBy->id])->save();

            $this->audit->record(
                AuditEvent::Updated,
                $user,
                $request,
                actor: $changedBy,
                oldValues: $oldValues,
                newValues: $newValues,
                reason: 'Account details edited.',
            );
        });
    }

    /**
     * Give a user exactly one role, replacing any they had. Who may do this is UserPolicy::changeRole.
     */
    public function changeRole(User $user, string $role, User $changedBy, Request $request): void
    {
        $oldRoles = $user->getRoleNames()->values()->all();

        if ($oldRoles === [$role]) {
            return;
        }

        DB::transaction(function () use ($user, $role, $changedBy, $request, $oldRoles): void {
            $user->syncRoles([$role]);

            $this->audit->record(
                AuditEvent::Updated,
                $user,
                $request,
                actor: $changedBy,
                oldValues: ['roles' => $oldRoles],
                newValues: ['roles' => [$role]],
                reason: 'Role changed.',
            );
        });
    }

    /**
     * Turn a user's log-in off and sign them out everywhere. Their history stays.
     * Who may do this is UserPolicy::deactivate.
     */
    public function deactivate(User $user, string $reason, User $changedBy, Request $request): void
    {
        DB::transaction(function () use ($user, $reason, $changedBy, $request): void {
            $this->setActive($user, false, $reason, $changedBy, $request);
            $this->sessions->endSessions($user);
        });
    }

    /**
     * Let a deactivated user log in again.
     */
    public function reactivate(User $user, string $reason, User $changedBy, Request $request): void
    {
        $this->setActive($user, true, $reason, $changedBy, $request);
    }

    /**
     * Set a new password for a user and sign them out everywhere else.
     *
     * Used by the Super Admin (Users page and app:reset-password). The user keeps this
     * password until they change it themselves in Settings > Security.
     */
    public function resetPassword(User $user, string $newPassword, ?string $keepSessionId = null): void
    {
        DB::transaction(function () use ($user, $newPassword, $keepSessionId): void {
            $user->update(['password' => $newPassword]);

            // Before the sessions end: that saves the user again.
            $this->audit->recordSaved(AuditEvent::Updated, $user, 'Password reset by an administrator.');
            $this->sessions->endSessions($user, $keepSessionId);
        });
    }

    private function setActive(User $user, bool $isActive, string $reason, User $changedBy, Request $request): void
    {
        if ($user->is_active === $isActive) {
            return;
        }

        DB::transaction(function () use ($user, $isActive, $reason, $changedBy, $request): void {
            $user->forceFill(['is_active' => $isActive, 'updated_by' => $changedBy->id])->save();

            $this->audit->record(
                AuditEvent::Updated,
                $user,
                $request,
                actor: $changedBy,
                oldValues: ['is_active' => ! $isActive],
                newValues: ['is_active' => $isActive],
                reason: $reason,
            );
        });
    }
}
