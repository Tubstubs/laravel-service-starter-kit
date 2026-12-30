<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    Role::findOrCreate('Editor')->syncPermissions([Permission::AuditView]);
    $this->admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();
});

test('the Super Admin changes a user role and the change is logged', function () {
    $user = User::factory()->withRole('Staff')->create();

    $this->actingAs($this->admin)
        ->put("/admin/users/{$user->id}/role", ['role' => 'Editor'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($user->refresh()->getRoleNames()->all())->toBe(['Editor'])
        ->and($user->can(Permission::AuditView))->toBeTrue();

    $log = AuditLog::query()->sole();
    expect($log->event)->toBe(AuditEvent::Updated)
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->auditable_id)->toBe($user->id)
        ->and($log->old_values)->toBe(['roles' => ['Staff']])
        ->and($log->new_values)->toBe(['roles' => ['Editor']]);
});

test('only the Super Admin may change roles', function () {
    $user = User::factory()->withRole('Staff')->create();

    $this->actingAs(User::factory()->withRole('Staff')->create())
        ->put("/admin/users/{$user->id}/role", ['role' => 'Editor'])
        ->assertForbidden();

    expect($user->refresh()->getRoleNames()->all())->toBe(['Staff']);
});

test('a Super Admin cannot change their own role', function () {
    User::factory()->withRole(RoleService::SUPER_ADMIN)->create();

    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->admin->id}/role", ['role' => 'Staff'])
        ->assertForbidden();

    expect($this->admin->refresh()->hasRole(RoleService::SUPER_ADMIN))->toBeTrue();
});

test('the last Super Admin keeps the role', function () {
    // No role holds users.manage, so give it to someone directly to reach this rule.
    $manager = User::factory()->withRole('Staff')->create();
    $manager->givePermissionTo(Permission::UsersManage);

    $this->actingAs($manager)
        ->put("/admin/users/{$this->admin->id}/role", ['role' => 'Staff'])
        ->assertForbidden();

    expect($this->admin->refresh()->hasRole(RoleService::SUPER_ADMIN))->toBeTrue();
});

test('the role must be one that exists', function () {
    $user = User::factory()->withRole('Staff')->create();

    $this->actingAs($this->admin)
        ->put("/admin/users/{$user->id}/role", ['role' => 'Owner'])
        ->assertSessionHasErrors(['role' => 'Choose one of the roles in the list.']);

    expect(AuditLog::query()->count())->toBe(0);
});

test('the users list offers Change Role only where the policy allows it', function () {
    $other = User::factory()->withRole('Staff')->create(['username' => 'ana']);

    $this->actingAs($this->admin)
        ->get('/admin/users')
        ->assertInertia(fn (Assert $page) => $page
            ->where('roleOptions', array_map(fn (string $name): array => ['value' => $name, 'label' => $name], ['Editor', 'Staff', RoleService::SUPER_ADMIN]))
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('rows.data', function ($rows) use ($other): bool {
                    $canChange = collect($rows)->pluck('can_change_role', 'username');

                    return $canChange[$other->username] === true && $canChange[$this->admin->username] === false;
                })
            )
        );
});
