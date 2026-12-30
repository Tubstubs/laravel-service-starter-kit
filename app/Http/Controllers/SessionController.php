<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SessionService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The signed-in user's own session: keep it open, or end it after the idle countdown.
 */
class SessionController extends Controller
{
    /**
     * The page's "Stay Signed In", or activity on a page that hasn't talked to the server for a while.
     * Reaching the server is enough: the session's last activity moves to now.
     */
    public function keepAlive(): Response
    {
        return response()->noContent();
    }

    /**
     * The idle countdown ran out on the page.
     */
    public function expire(Request $request, SessionService $sessions, #[CurrentUser] User $user): RedirectResponse
    {
        $minutes = $sessions->timeoutMinutes();
        $sessions->endIdleSession($user, $request);

        return redirect()->route('login')
            ->with('status', "You were signed out after {$minutes} minutes without activity.");
    }
}
