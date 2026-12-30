<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStatusRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserStatusController extends Controller
{
    /**
     * The Super Admin deactivates a user, or lets a deactivated one log in again.
     */
    public function update(UserStatusRequest $request, User $user, #[CurrentUser] User $admin, UserService $users): RedirectResponse
    {
        $reason = $request->string('reason')->trim()->value();

        if ($request->boolean('is_active')) {
            $users->reactivate($user, $reason, $admin, $request);
            $message = "{$user->name} can log in again.";
        } else {
            $users->deactivate($user, $reason, $admin, $request);
            $message = "{$user->name} is deactivated and signed out.";
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
