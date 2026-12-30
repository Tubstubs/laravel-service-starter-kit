<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\TableRequest;
use App\Models\User;
use App\Services\RoleService;
use App\Services\TableQueryService;
use App\Services\UserService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * List every user. Someone with users.view only looks, and unlocks with users.unlock; only the
     * Super Admin adds, edits and deactivates accounts, resets passwords and changes roles.
     */
    public function index(TableRequest $request, #[CurrentUser] User $viewer, RoleService $roles): Response
    {
        $canManage = $viewer->can(Permission::UsersManage);
        $roleOptions = $roles->options();
        // is_active as stored: 1 can log in, 0 is deactivated.
        $statusOptions = [['value' => '1', 'label' => 'Active'], ['value' => '0', 'label' => 'Deactivated']];

        $table = TableQueryService::for(User::query()->with('roles:id,name'), $request)
            ->search($canManage ? ['name', 'username', 'email'] : ['name', 'username'])
            ->filters([
                TableQueryService::in('role', 'roles.name', array_column($roleOptions, 'value')),
                TableQueryService::in('status', 'is_active', array_column($statusOptions, 'value')),
            ])
            ->sorts(['name' => 'name', 'username' => 'username'], default: 'name');

        return Inertia::render('admin/users/Index', [
            // Deferred: the page opens at once with a skeleton, then the list loads.
            'rows' => Inertia::defer(fn () => $table->paginate()->through(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                // Only for the edit form.
                'email' => $canManage ? $user->email : null,
                'roles' => $user->getRoleNames()->values()->all(),
                'is_active' => $user->is_active,
                // Shown as "Locked until 2:45 PM" while too many wrong passwords keep them out.
                'locked_until' => $user->isLocked() ? $user->locked_until?->format('g:i A') : null,
                // Not on your own account or the last active Super Admin (UserPolicy).
                'can_change_role' => $viewer->can('changeRole', $user),
                'can_deactivate' => $viewer->can('deactivate', $user),
            ])),
            'facets' => Inertia::defer(fn () => $table->facets()),
            'roleOptions' => $roleOptions,
            'statusOptions' => $statusOptions,
        ]);
    }

    /**
     * The Super Admin adds an account.
     */
    public function store(UserStoreRequest $request, #[CurrentUser] User $admin, UserService $users): RedirectResponse
    {
        $user = $users->createUser(
            $request->details(),
            $request->string('role')->value(),
            $request->string('password')->value(),
            $admin,
            $request,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Added {$user->name}. Hand over the password in person, not by chat.",
        ]);

        return back();
    }
}
