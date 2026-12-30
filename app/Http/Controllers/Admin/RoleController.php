<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Http\Requests\TableRequest;
use App\Services\RoleService;
use App\Services\TableQueryService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * List the roles with what each one can do.
     */
    public function index(TableRequest $request, RoleService $roles): Response
    {
        $table = TableQueryService::for(Role::query()->with('permissions:id,name')->withCount('users'), $request)
            ->search(['name'])
            ->sorts(['name' => 'name', 'people' => 'users_count'], default: 'name');

        return Inertia::render('admin/roles/Index', [
            // Deferred: the page opens at once with a skeleton, then the list loads.
            'rows' => Inertia::defer(fn () => $table->paginate()->through(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $roles->permissionNames($role),
                'users_count' => $role->getAttribute('users_count'),
                'locked' => $roles->isSuperAdmin($role),
            ])),
            'facets' => Inertia::defer(fn () => $table->facets()),
            'permissions' => array_map(fn (Permission $permission): array => [
                'value' => $permission->value,
                'label' => $permission->label(),
                'area' => $permission->area(),
            ], Permission::assignable()),
        ]);
    }

    public function store(RoleRequest $request, RoleService $roles): RedirectResponse
    {
        $role = $roles->create($request->string('name')->trim()->value(), $request->permissionNames());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Added the {$role->name} role."]);

        return back();
    }

    public function update(RoleRequest $request, Role $role, RoleService $roles): RedirectResponse
    {
        $roles->update($role, $request->string('name')->trim()->value(), $request->permissionNames());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Saved the {$role->name} role."]);

        return back();
    }

    public function destroy(Role $role, RoleService $roles): RedirectResponse
    {
        $roles->delete($role);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Deleted the {$role->name} role."]);

        return back();
    }
}
