<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserPasswordResetRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserPasswordController extends Controller
{
    /**
     * The Super Admin sets a new password for a user.
     */
    public function update(UserPasswordResetRequest $request, User $user, UserService $users): RedirectResponse
    {
        $users->resetPassword($user, $request->string('password')->value(), $request->session()->getId());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Password changed for {$user->name}. Hand it over in person, not by chat.",
        ]);

        return back();
    }
}
