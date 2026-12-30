<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\TableRequest;
use App\Models\User;
use App\Services\TableQueryService;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List every user so the Super Admin can reset a password.
     */
    public function index(TableRequest $request): Response
    {
        $table = TableQueryService::for(User::query()->with('roles:id,name'), $request)
            ->search(['name', 'username', 'email'])
            ->sorts(['name' => 'name', 'username' => 'username'], default: 'name');

        return Inertia::render('admin/users/Index', [
            // Deferred: the page opens at once with a skeleton, then the list loads.
            'rows' => Inertia::defer(fn () => $table->paginate()->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'roles' => $user->getRoleNames()->values()->all(),
            ])),
            'facets' => Inertia::defer(fn () => $table->facets()),
        ]);
    }
}
