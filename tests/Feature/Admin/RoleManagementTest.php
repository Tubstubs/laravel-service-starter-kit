<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Super Admin');
});

test('the super admin can open the roles page and the list loads after it opens', function () {
    $this->actingAs($this->admin)
        ->get('/admin/roles')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/roles/Index')
            ->missing('rows')
            ->where('permissions.0', ['value' => 'categories.view', 'label' => 'See categories', 'area' => 'Categories'])
            // Never offered: only the Super Admin has them.
            ->where('permissions', fn ($permissions): bool => collect($permissions)->pluck('value')->intersect(['users.manage', 'roles.manage', 'app-settings.manage'])->isEmpty())
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('rows.data', 2)
                ->where('rows.data.0.name', 'Staff')
                ->where('rows.data.1.locked', true)
            )
        );
});

test('other roles and guests cannot open or change roles', function () {
    $staff = User::factory()->create()->assignRole('Staff');
    $role = Role::findByName('Staff');

    $this->actingAs($staff)->get('/admin/roles')->assertForbidden();
    $this->actingAs($staff)->post('/admin/roles', ['name' => 'Boss', 'permissions' => []])->assertForbidden();
    $this->actingAs($staff)->put("/admin/roles/{$role->id}", ['name' => 'Boss', 'permissions' => []])->assertForbidden();
    $this->actingAs($staff)->delete("/admin/roles/{$role->id}")->assertForbidden();

    auth()->logout();
    $this->get('/admin/roles')->assertRedirect('/login');
});

test('the super admin can add a role with permissions', function () {
    $this->actingAs($this->admin)
        ->post('/admin/roles', ['name' => 'Viewer', 'permissions' => ['categories.view']])
        ->assertSessionHasNoErrors();

    $viewer = User::factory()->create()->assignRole('Viewer');

    expect($viewer->can('categories.view'))->toBeTrue()
        ->and($viewer->can('categories.manage'))->toBeFalse();
});

test('a role can be renamed and its permissions changed', function () {
    $role = Role::findByName('Staff');

    $this->actingAs($this->admin)
        ->put("/admin/roles/{$role->id}", ['name' => 'Clerk', 'permissions' => ['categories.view']])
        ->assertSessionHasNoErrors();

    $role->refresh();

    expect($role->name)->toBe('Clerk')
        ->and($role->permissions->pluck('name')->all())->toBe(['categories.view']);
});

test('super admin only permissions cannot be given to a role', function (string $permission) {
    $this->actingAs($this->admin)
        ->post('/admin/roles', ['name' => 'Sneaky', 'permissions' => [$permission]])
        ->assertSessionHasErrors('permissions.0');

    expect(Role::where('name', 'Sneaky')->exists())->toBeFalse();
})->with(['users.manage', 'roles.manage', 'app-settings.manage', 'no-such.permission']);

test('names must be unique and Super Admin is taken', function (string $name) {
    $this->actingAs($this->admin)
        ->post('/admin/roles', ['name' => $name, 'permissions' => []])
        ->assertSessionHasErrors('name');
})->with(['Staff', 'Super Admin']);

test('the super admin role cannot be edited or deleted', function () {
    $role = Role::findByName('Super Admin');

    $this->actingAs($this->admin)
        ->put("/admin/roles/{$role->id}", ['name' => 'Owner', 'permissions' => []])
        ->assertForbidden();
    $this->actingAs($this->admin)->delete("/admin/roles/{$role->id}")->assertForbidden();

    expect($role->refresh()->name)->toBe('Super Admin');
});

test('an empty role can be deleted, a role with people in it cannot', function () {
    $empty = Role::findOrCreate('Temporary');
    $used = Role::findByName('Staff');
    User::factory()->create()->assignRole($used);

    $this->actingAs($this->admin)->delete("/admin/roles/{$empty->id}")->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->delete("/admin/roles/{$used->id}")->assertSessionHasErrors('role');

    expect(Role::where('name', 'Temporary')->exists())->toBeFalse()
        ->and(Role::where('name', 'Staff')->exists())->toBeTrue();
});

test('changes to a role go to the audit trail, with what changed', function () {
    $this->actingAs($this->admin)->post('/admin/roles', ['name' => 'Viewer', 'permissions' => ['categories.view']]);
    $role = Role::findByName('Viewer');
    $this->actingAs($this->admin)->put("/admin/roles/{$role->id}", ['name' => 'Viewer', 'permissions' => ['categories.view', 'audit.view']]);
    $this->actingAs($this->admin)->put("/admin/roles/{$role->id}", ['name' => 'Viewer', 'permissions' => ['audit.view', 'categories.view']]);
    $this->actingAs($this->admin)->delete("/admin/roles/{$role->id}");

    [$added, $edited, $deleted] = AuditLog::query()->where('auditable_type', Role::class)->orderBy('id')->get()->all();

    expect($added->event)->toBe(AuditEvent::Created)
        ->and($edited->old_values)->toBe(['permissions' => ['categories.view']])
        ->and($edited->new_values)->toBe(['permissions' => ['audit.view', 'categories.view']])
        // Saving the same ticks again in between is not a change.
        ->and($deleted->event)->toBe(AuditEvent::Deleted)
        ->and($deleted->old_values['name'])->toBe('Viewer');
});
