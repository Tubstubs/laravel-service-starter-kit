<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class UserService
{
    /**
     * Create a Super Admin account. Used by app:create-super-admin.
     */
    public function createSuperAdmin(string $name, string $username, ?string $email, string $password): User
    {
        return DB::transaction(function () use ($name, $username, $email, $password) {
            $user = User::create([
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'password' => $password,
            ]);

            return $user->assignRole(Role::findOrCreate('Super Admin'));
        });
    }

    /**
     * Set a new password for a user and sign them out everywhere else.
     *
     * Used by the Super Admin (Users page and app:reset-password). The user keeps this
     * password until they change it themselves in Settings > Security.
     */
    public function resetPassword(User $user, string $newPassword, ?string $keepSessionId = null): void
    {
        // A new remember token signs out every "Remember me" cookie this user has.
        $user->setRememberToken(Str::random(60));
        $user->update(['password' => $newPassword]);

        // Sign out the browsers the user is logged in on right now (database sessions only).
        if (config()->string('session.driver') === 'database') {
            DB::table(config()->string('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($keepSessionId !== null, fn (Builder $query) => $query->where('id', '!=', $keepSessionId))
                ->delete();
        }
    }
}
