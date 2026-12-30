<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserDetailsController extends Controller
{
    /**
     * The Super Admin corrects a user's name, username or email.
     */
    public function update(UserUpdateRequest $request, User $user, #[CurrentUser] User $admin, UserService $users): RedirectResponse
    {
        $users->updateDetails($user, $request->details(), $admin, $request);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Saved {$user->name}'s details.",
        ]);

        return back();
    }
}
