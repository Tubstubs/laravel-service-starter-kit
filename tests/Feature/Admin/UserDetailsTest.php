<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();
    $this->user = User::factory()->withRole('Staff')->create(['name' => 'Ana Reyes', 'username' => 'ana', 'email' => 'ana@example.com']);
});

test('the Super Admin edits an account, and only what changed is logged', function () {
    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->user->id}", ['name' => 'Ana Reyes', 'username' => 'Ana.R', 'email' => ''])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->user->refresh();

    expect($this->user->username)->toBe('ana.r')
        ->and($this->user->email)->toBeNull()
        ->and($this->user->updated_by)->toBe($this->admin->id);

    $log = AuditLog::query()->sole();

    expect($log->old_values)->toEqual(['username' => 'ana', 'email' => 'ana@example.com'])
        ->and($log->new_values)->toEqual(['username' => 'ana.r', 'email' => null]);
});

test('saving without a change logs nothing', function () {
    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->user->id}", ['name' => 'Ana Reyes', 'username' => 'ana', 'email' => 'ana@example.com'])
        ->assertSessionHasNoErrors();

    expect(AuditLog::query()->count())->toBe(0);
});

test('a username another account uses is refused', function () {
    $this->actingAs($this->admin)
        ->put("/admin/users/{$this->user->id}", ['name' => 'Ana', 'username' => $this->admin->username, 'email' => null])
        ->assertSessionHasErrors(['username' => 'Another account already uses this username.']);
});

test('only the Super Admin may edit accounts', function () {
    $this->actingAs($this->user)
        ->put("/admin/users/{$this->user->id}", ['name' => 'Boss', 'username' => 'boss', 'email' => null])
        ->assertForbidden();

    expect($this->user->refresh()->name)->toBe('Ana Reyes');
});
