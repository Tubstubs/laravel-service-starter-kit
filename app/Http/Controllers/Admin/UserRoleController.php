<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRoleRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserRoleController extends Controller
{
    /**
     * The Super Admin gives a user another role.
     */
    public function update(UserRoleRequest $request, User $user, #[CurrentUser] User $admin, UserService $users): RedirectResponse
    {
        $role = $request->string('role')->value();

        $users->changeRole($user, $role, $admin, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$user->name} now has the {$role} role."]);

        return back();
    }
}
