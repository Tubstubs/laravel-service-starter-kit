<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List every user so the Super Admin can reset a password.
     */
    public function index(): Response
    {
        // Deferred: the page opens at once with a skeleton, then the list loads.
        $users = Inertia::defer(fn () => User::query()
            ->with('roles:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email'])
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values()->all(),
            ]));

        return Inertia::render('admin/users/Index', [
            'users' => $users,
        ]);
    }
}
