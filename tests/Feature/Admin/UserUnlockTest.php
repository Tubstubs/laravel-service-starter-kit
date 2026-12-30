<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/** Someone who sees the user list and unlocks accounts, but manages none. */
function helpDesk(): User
{
    Role::findOrCreate('Help Desk')->syncPermissions([Permission::UsersView, Permission::UsersUnlock]);

    return User::factory()->withRole('Help Desk')->create(['name' => 'Ana Reyes']);
}

test('someone with users.unlock can unlock a locked account early', function () {
    $helper = helpDesk();
    $locked = User::factory()->locked()->create();

    $this->actingAs($helper)
        ->delete(route('admin.users.lock.destroy', $locked))
        ->assertRedirect();

    $locked->refresh();
    expect($locked->isLocked())->toBeFalse()
        ->and($locked->failed_login_attempts)->toBe(0);

    $log = AuditLog::query()->where('auditable_id', $locked->id)->sole();
    expect($log->event)->toBe(AuditEvent::Updated)
        ->and($log->user_id)->toBe($helper->id)
        ->and($log->new_values)->toBe(['locked_until' => null]);
});

test('an unlocked user can log in right away', function () {
    $locked = User::factory()->locked()->create();

    $this->actingAs(helpDesk())
        ->delete(route('admin.users.lock.destroy', $locked));
    auth()->logout();

    $this->post(route('login.store'), ['username' => $locked->username, 'password' => 'password']);

    $this->assertAuthenticatedAs($locked);
});

test('other roles cannot unlock an account', function () {
    $locked = User::factory()->locked()->create();

    $this->actingAs(User::factory()->withRole('Staff')->create())
        ->delete(route('admin.users.lock.destroy', $locked))
        ->assertForbidden();

    expect($locked->refresh()->isLocked())->toBeTrue();
});

test('the users list shows who is locked and until when', function () {
    $this->freezeSecond();
    $helper = helpDesk();
    User::factory()->locked()->create(['name' => 'Ben Cruz']);
    User::factory()->create(['name' => 'Carla Diaz']);

    $this->actingAs($helper)
        ->get(route('admin.users.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.can', fn ($can) => $can['users.unlock'] === true)
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('rows.data.0.locked_until', null)
                ->where('rows.data.1.locked_until', now()->addMinutes(3)->format('g:i A'))
                ->where('rows.data.2.locked_until', null)
            )
        );
});
