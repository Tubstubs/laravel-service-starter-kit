<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('a super admin password can be reset from the server', function () {
    $user = User::factory()->create(['username' => 'jdelacruz'])->assignRole('Super Admin');

    $this->artisan('app:reset-password', ['username' => 'jdelacruz'])
        ->expectsQuestion('New password', 'a-new-password')
        ->assertSuccessful();

    expect(Hash::check('a-new-password', $user->refresh()->password))->toBeTrue();
});

test('other accounts are refused and keep their password', function () {
    $user = User::factory()->create(['username' => 'jdelacruz'])->assignRole('Staff');

    $this->artisan('app:reset-password', ['username' => 'jdelacruz'])
        ->expectsOutput('This command only resets Super Admin accounts. Reset other users on the Users page.')
        ->assertFailed();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('a password that breaks the password rules is refused', function () {
    $user = User::factory()->create(['username' => 'jdelacruz'])->assignRole('Super Admin');

    $this->artisan('app:reset-password', ['username' => 'jdelacruz'])
        ->expectsQuestion('New password', 'short')
        ->assertFailed();

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
});

test('an unknown username is refused', function () {
    $this->artisan('app:reset-password', ['username' => 'nobody'])
        ->expectsOutput('No user with that username.')
        ->assertFailed();
});
