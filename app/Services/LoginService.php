<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

/**
 * Logging in with a username and password, and the account lock after too many wrong
 * passwords in a row. Someone with users.unlock can lift a lock early from the Users page.
 */
class LoginService
{
    /** Wrong passwords in a row before the account locks. */
    public const DEFAULT_MAX_ATTEMPTS = 3;

    /** How long a lock lasts, in minutes. */
    public const DEFAULT_LOCK_MINUTES = 3;

    public function __construct(
        private SystemSettingService $settings,
        private AuditLogService $audit,
    ) {}

    /**
     * Check the username and password. Returns the user, or null for an unknown username, a wrong
     * password, a deactivated account, or a locked one, which is refused even with the
     * right password. The caller answers all four the same way: failedException().
     */
    public function attempt(Request $request): ?User
    {
        $user = User::query()
            ->where('username', $request->string(Fortify::username())->lower()->value())
            ->first();

        if ($user === null || $user->isLocked()) {
            // As slow as checking a password, so the time it takes tells nothing either.
            Hash::make('nobody');

            return null;
        }

        $password = $request->string('password')->value();

        if (! Hash::check($password, $user->password)) {
            $this->recordFailure($user, $request);

            return null;
        }

        if (! $user->is_active) {
            $this->audit->record(AuditEvent::LoginFailed, $user, $request, reason: 'Account is deactivated.');

            return null;
        }

        $user->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ]);

        if (Hash::needsRehash($user->password)) {
            $user->password = $password;
        }

        $user->save();

        return $user;
    }

    /**
     * Note that the user is now logged in.
     */
    public function recordLogin(User $user, Request $request): void
    {
        $user->forceFill(['last_login_at' => now()])->save();

        $this->audit->record(AuditEvent::Login, $user, $request, actor: $user);
    }

    /**
     * Lift a lock before it runs out. Used by the Users page.
     */
    public function unlock(User $user, User $unlockedBy, Request $request): void
    {
        DB::transaction(function () use ($user, $unlockedBy, $request): void {
            $lockedUntil = $user->locked_until?->toIso8601String();

            $user->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();

            $this->audit->record(
                AuditEvent::Updated,
                $user,
                $request,
                actor: $unlockedBy,
                oldValues: ['locked_until' => $lockedUntil],
                newValues: ['locked_until' => null],
                reason: 'Unlocked before the lock ran out.',
            );
        });
    }

    public function maxAttempts(): int
    {
        return max(1, $this->settings->integer('login_max_attempts', self::DEFAULT_MAX_ATTEMPTS));
    }

    public function lockMinutes(): int
    {
        return max(1, $this->settings->integer('login_lock_minutes', self::DEFAULT_LOCK_MINUTES));
    }

    /**
     * Count one more wrong password and lock the account when it reaches the limit.
     * A lock that has run out starts the count again from zero.
     */
    private function recordFailure(User $user, Request $request): void
    {
        DB::transaction(function () use ($user, $request): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);

            $attempts = $user->locked_until === null ? $user->failed_login_attempts + 1 : 1;
            $locks = $attempts >= $this->maxAttempts();

            $user->forceFill([
                'failed_login_attempts' => $attempts,
                'locked_until' => $locks ? now()->addMinutes($this->lockMinutes()) : null,
            ])->save();

            $this->audit->record(
                AuditEvent::LoginFailed,
                $user,
                $request,
                newValues: ['failed_login_attempts' => $attempts],
            );

            if ($locks) {
                $this->audit->record(
                    AuditEvent::Updated,
                    $user,
                    $request,
                    oldValues: ['locked_until' => null],
                    newValues: ['locked_until' => $user->locked_until?->toIso8601String()],
                    reason: "Locked after {$attempts} wrong passwords in a row.",
                );
            }
        });
    }

    /**
     * The one answer to every failed log-in, so the login page never tells which usernames exist.
     * It explains the lock to everyone instead of saying which account has one.
     */
    public function failedException(): ValidationException
    {
        $tries = $this->maxAttempts();
        $minutes = $this->lockMinutes();

        return ValidationException::withMessages([
            Fortify::username() => "Wrong username or password. After {$tries} wrong ".Str::plural('try', $tries)
                ." in a row, an account locks for {$minutes} ".Str::plural('minute', $minutes).'. Ask your administrator if you need help.',
        ]);
    }
}
