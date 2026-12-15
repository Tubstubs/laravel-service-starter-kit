<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\PendingCommand;

function createSuperAdmin(string $password, string $confirmation, string $email = ''): PendingCommand
{
    return test()->artisan('app:create-super-admin')
        ->expectsQuestion('Name', 'Juan Dela Cruz')
        ->expectsQuestion('Username', 'jdelacruz')
        ->expectsQuestion('Email (optional, press Enter to skip)', $email)
        ->expectsQuestion('Password', $password)
        ->expectsQuestion('Confirm password', $confirmation);
}

test('a super admin is created, even before the roles are seeded', function () {
    createSuperAdmin('a-new-password', 'a-new-password')->assertSuccessful();

    $user = User::where('username', 'jdelacruz')->sole();

    expect($user->name)->toBe('Juan Dela Cruz')
        ->and($user->email)->toBeNull()
        ->and($user->hasRole('Super Admin'))->toBeTrue()
        ->and(Hash::check('a-new-password', $user->password))->toBeTrue();
});

test('a wrong password confirmation is refused', function () {
    createSuperAdmin('a-new-password', 'another-password')->assertFailed();

    expect(User::count())->toBe(0);
});

test('a password that breaks the password rules is refused', function () {
    createSuperAdmin('short', 'short')->assertFailed();

    expect(User::count())->toBe(0);
});

test('a username that is already taken is refused', function () {
    User::factory()->create(['username' => 'jdelacruz']);

    createSuperAdmin('a-new-password', 'a-new-password')->assertFailed();

    expect(User::count())->toBe(1);
});

test('an email that is invalid or already taken is refused', function (string $email) {
    User::factory()->create(['email' => 'taken@example.com']);

    createSuperAdmin('a-new-password', 'a-new-password', $email)->assertFailed();

    expect(User::count())->toBe(1);
})->with(['not-an-email', 'taken@example.com']);
