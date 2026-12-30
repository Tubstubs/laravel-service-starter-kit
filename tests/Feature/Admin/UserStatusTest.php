<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('the Super Admin deactivates a user, who is signed out and the reason logged', function () {
    config(['session.driver' => 'database']);
    $admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();
    $user = User::factory()->withRole('Staff')->create(['remember_token' => 'old-token']);
    DB::table('sessions')->insert(['id' => 'open-session', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);

    $this->actingAs($admin)
        ->put("/admin/users/{$user->id}/status", ['is_active' => false, 'reason' => 'Resigned on 15 December.'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->is_active)->toBeFalse()
        ->and($user->remember_token)->not->toBe('old-token')
        ->and(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse();

    $log = AuditLog::query()->sole();
    expect($log->event)->toBe(AuditEvent::Updated)
        ->and($log->user_id)->toBe($admin->id)
        ->and($log->old_values)->toBe(['is_active' => true])
        ->and($log->new_values)->toBe(['is_active' => false])
        ->and($log->reason)->toBe('Resigned on 15 December.');
});

test('the Super Admin reactivates a user, who can log in again', function () {
    $admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();
    $user = User::factory()->deactivated()->create();

    $this->actingAs($admin)
        ->put("/admin/users/{$user->id}/status", ['is_active' => true, 'reason' => 'Rehired.'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->is_active)->toBeTrue()
        ->and(AuditLog::query()->sole()->new_values)->toBe(['is_active' => true]);

    auth()->logout();
    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password']);
    $this->assertAuthenticatedAs($user);
});

test('a deactivated user cannot log in, and gets the same answer as a wrong password', function () {
    $user = User::factory()->deactivated()->create();

    // LoginLockoutTest checks that the message is the same as for any wrong username or password.
    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])
        ->assertSessionHasErrors('username');

    $this->assertGuest();
    expect(AuditLog::query()->sole()->reason)->toBe('Account is deactivated.');
});

test('only the Super Admin may deactivate or reactivate users', function (bool $isActive) {
    $user = User::factory()->create(['is_active' => ! $isActive]);

    $this->actingAs(User::factory()->withRole('Staff')->create())
        ->put("/admin/users/{$user->id}/status", ['is_active' => $isActive, 'reason' => 'Because.'])
        ->assertForbidden();

    expect($user->refresh()->is_active)->toBe(! $isActive);
})->with(['deactivate' => false, 'reactivate' => true]);

test('a Super Admin cannot deactivate their own account', function () {
    $admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();
    User::factory()->withRole(RoleService::SUPER_ADMIN)->create();

    $this->actingAs($admin)
        ->put("/admin/users/{$admin->id}/status", ['is_active' => false, 'reason' => 'Leaving.'])
        ->assertForbidden();

    expect($admin->refresh()->is_active)->toBeTrue();
});

test('the last active Super Admin cannot be deactivated or lose the role', function () {
    // No role holds users.manage, so give it to someone directly to reach this rule.
    $manager = User::factory()->withRole('Staff')->create();
    $manager->givePermissionTo('users.manage');
    $lastAdmin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();
    User::factory()->withRole(RoleService::SUPER_ADMIN)->deactivated()->create();

    $this->actingAs($manager)
        ->put("/admin/users/{$lastAdmin->id}/status", ['is_active' => false, 'reason' => 'Leaving.'])
        ->assertForbidden();

    $this->actingAs($manager)
        ->put("/admin/users/{$lastAdmin->id}/role", ['role' => 'Staff'])
        ->assertForbidden();

    expect($lastAdmin->refresh()->is_active)->toBeTrue();
});

test('a status change needs a reason', function () {
    $admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->put("/admin/users/{$user->id}/status", ['is_active' => false, 'reason' => ''])
        ->assertSessionHasErrors(['reason' => 'Write why, so the audit log shows it.']);

    expect($user->refresh()->is_active)->toBeTrue();
});

test('the users list shows status, filters by it and offers Deactivate only where allowed', function () {
    $admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create(['username' => 'admin']);
    User::factory()->withRole('Staff')->create(['username' => 'ana']);
    User::factory()->withRole('Staff')->deactivated()->create(['username' => 'ben']);

    $this->actingAs($admin)
        ->get('/admin/users')
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('rows.data', function ($rows): bool {
                    $byName = collect($rows)->keyBy('username');

                    return $byName['ana']['is_active'] === true && $byName['ana']['can_deactivate'] === true
                        && $byName['ben']['is_active'] === false
                        && $byName['admin']['can_deactivate'] === false;
                })
                ->where('facets.status', ['1' => 2, '0' => 1])
            )
        );

    $this->actingAs($admin)
        ->get('/admin/users?filter[status]=0')
        ->assertInertia(fn (Assert $page) => $page
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('rows.data', 1)
                ->where('rows.data.0.username', 'ben')
            )
        );
});
