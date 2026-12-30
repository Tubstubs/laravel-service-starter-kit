<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $this->admin = User::factory()->create()->assignRole('Super Admin');
});

test('the super admin can open the users page', function () {
    $this->actingAs($this->admin)->get('/admin/users')->assertOk();
});

test('the users list loads after the page opens', function () {
    User::factory()->create()->assignRole('Staff');

    $this->actingAs($this->admin)
        ->get('/admin/users')
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/users/Index')
            ->missing('rows')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('rows.data', 2)
                ->where('rows.data.0.roles', fn ($roles) => count($roles) === 1)
            )
        );
});

test('other roles cannot open the users page or reset passwords', function (string $role) {
    $user = User::factory()->create()->assignRole($role);
    $target = User::factory()->create();

    $this->actingAs($user)->get('/admin/users')->assertForbidden();
    $this->actingAs($user)
        ->put("/admin/users/{$target->id}/password", ['password' => 'a-new-password'])
        ->assertForbidden();

    expect(Hash::check('password', $target->refresh()->password))->toBeTrue();
})->with(['Staff']);

test('guests are sent to the login page', function () {
    $this->get('/admin/users')->assertRedirect('/login');
});

test('the super admin can set a new password for a user', function () {
    $target = User::factory()->create();

    $this->actingAs($this->admin)
        ->from('/admin/users')
        ->put("/admin/users/{$target->id}/password", ['password' => 'a-new-password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/admin/users');

    expect(Hash::check('a-new-password', $target->refresh()->password))->toBeTrue();
});

test('a password that breaks the password rules is refused', function () {
    $target = User::factory()->create();

    $this->actingAs($this->admin)
        ->from('/admin/users')
        ->put("/admin/users/{$target->id}/password", ['password' => 'short'])
        ->assertSessionHasErrors('password');

    expect(Hash::check('password', $target->refresh()->password))->toBeTrue();
});

test('a reset signs the user out of their open sessions', function () {
    config(['session.driver' => 'database']);
    $target = User::factory()->create();

    DB::table('sessions')->insert([
        'id' => 'target-session',
        'user_id' => $target->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($this->admin)
        ->put("/admin/users/{$target->id}/password", ['password' => 'a-new-password']);

    expect(DB::table('sessions')->where('user_id', $target->id)->exists())->toBeFalse();
});

test('users can still change their own password with their current one', function () {
    $user = User::factory()->create()->assignRole('Staff');

    $this->actingAs($user)
        ->from('/settings/security')
        ->put('/settings/password', [
            'current_password' => 'password',
            'password' => 'my-own-password',
            'password_confirmation' => 'my-own-password',
        ])
        ->assertSessionHasNoErrors();

    expect(Hash::check('my-own-password', $user->refresh()->password))->toBeTrue();
});
