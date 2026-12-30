<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newAccount(array $overrides = []): array
{
    return [
        'name' => 'Ana Reyes',
        'username' => 'Ana.Reyes',
        'email' => 'ana@example.com',
        'role' => 'Staff',
        'password' => 'Starting-Pass-2026!',
        ...$overrides,
    ];
}

test('the Super Admin adds a user, who can log in, and it is logged without the password', function () {
    $this->actingAs($this->admin)
        ->post('/admin/users', newAccount())
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $user = User::query()->where('username', 'ana.reyes')->sole();

    expect($user->email)->toBe('ana@example.com')
        ->and($user->created_by)->toBe($this->admin->id)
        ->and($user->getRoleNames()->all())->toBe(['Staff']);

    $log = AuditLog::query()->sole();

    expect($log->event)->toBe(AuditEvent::Created)
        ->and($log->user_id)->toBe($this->admin->id)
        ->and($log->auditable_id)->toBe($user->id)
        ->and($log->new_values)->toEqual(['name' => 'Ana Reyes', 'username' => 'ana.reyes', 'email' => 'ana@example.com', 'roles' => ['Staff']]);

    auth()->logout();
    $this->post(route('login.store'), ['username' => 'ana.reyes', 'password' => 'Starting-Pass-2026!']);
    $this->assertAuthenticatedAs($user);
});

test('the email is optional, for more than one user', function () {
    User::factory()->create(['email' => null]);

    $this->actingAs($this->admin)
        ->post('/admin/users', newAccount(['email' => '']))
        ->assertSessionHasNoErrors();

    expect(User::query()->where('username', 'ana.reyes')->sole()->email)->toBeNull();
});

test('only the Super Admin may add users', function () {
    $this->actingAs(User::factory()->withRole('Staff')->create())
        ->post('/admin/users', newAccount())
        ->assertForbidden();

    expect(User::query()->where('username', 'ana.reyes')->exists())->toBeFalse();
});

test('the add form says what to fix', function () {
    User::factory()->create(['username' => 'taken', 'email' => 'taken@example.com']);

    $this->actingAs($this->admin)
        ->post('/admin/users', ['name' => '', 'username' => 'Taken', 'email' => 'taken@example.com', 'role' => 'Owner', 'password' => ''])
        ->assertSessionHasErrors([
            'name' => "Enter the person's name.",
            'username' => 'Another account already uses this username.',
            'email' => 'Another account already uses this email.',
            'role' => 'Choose one of the roles in the list.',
            'password' => 'Type a password or generate one.',
        ]);
});
