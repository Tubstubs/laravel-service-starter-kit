<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserLockController extends Controller
{
    /**
     * Lift a log-in lock so the user can try again now.
     */
    public function destroy(Request $request, User $user, #[CurrentUser] User $unlockedBy, LoginService $logins): RedirectResponse
    {
        if ($user->isLocked()) {
            $logins->unlock($user, $unlockedBy, $request);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "{$user->name} can log in again.",
        ]);

        return back();
    }
}
