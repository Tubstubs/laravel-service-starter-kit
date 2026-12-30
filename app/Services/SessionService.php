<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Session timeout: sign out after a stretch with no activity, and end a user's open sessions.
 */
class SessionService
{
    /** Minutes without activity before sign-out, until the Super Admin picks another. */
    public const DEFAULT_TIMEOUT_MINUTES = 30;

    public const MIN_TIMEOUT_MINUTES = 15;

    public const MAX_TIMEOUT_MINUTES = 480;

    /** How long before sign-out the warning shows. */
    public const WARNING_SECONDS = 120;

    private const TIMEOUT_KEY = 'session_timeout_minutes';

    public function __construct(
        private SystemSettingService $settings,
        private AuditLogService $audit,
    ) {}

    /**
     * Minutes without activity before sign-out, kept inside the allowed range.
     */
    public function timeoutMinutes(): int
    {
        $minutes = $this->settings->integer(self::TIMEOUT_KEY, self::DEFAULT_TIMEOUT_MINUTES);

        return max(self::MIN_TIMEOUT_MINUTES, min(self::MAX_TIMEOUT_MINUTES, $minutes));
    }

    /**
     * The Super Admin changes the timeout for everyone.
     */
    public function updateTimeout(int $minutes, User $user, Request $request): void
    {
        $this->settings->changeInteger(self::TIMEOUT_KEY, $this->timeoutMinutes(), $minutes, 'Minutes without activity before sign-out', $user, $request);
    }

    /**
     * What every signed-in page needs to run the countdown.
     *
     * @return array{minutes: int, warning_seconds: int}
     */
    public function timeoutForPage(): array
    {
        return [
            'minutes' => $this->timeoutMinutes(),
            'warning_seconds' => self::WARNING_SECONDS,
        ];
    }

    /**
     * Sign out a session that went quiet for too long. The page asks for this when its countdown ends.
     */
    public function endIdleSession(User $user, Request $request): void
    {
        $this->audit->record(
            AuditEvent::Logout,
            $user,
            $request,
            actor: $user,
            reason: "Signed out after {$this->timeoutMinutes()} minutes without activity.",
        );

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /**
     * End every open browser session of this user, except the one being kept. A new remember token
     * stops any remember cookie from signing a browser back in. Open sessions can only be ended when
     * they are kept in the database (SESSION_DRIVER=database, the default).
     */
    public function endSessions(User $user, ?string $keepSessionId = null): void
    {
        $user->setRememberToken(Str::random(60));
        $user->save();

        if (config()->string('session.driver') !== 'database') {
            return;
        }

        DB::table(config()->string('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->when($keepSessionId !== null, fn (Builder $query) => $query->where('id', '!=', $keepSessionId))
            ->delete();
    }
}
