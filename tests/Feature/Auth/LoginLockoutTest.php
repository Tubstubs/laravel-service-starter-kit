<?php

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\SystemSettingService;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

function tryLogin(User $user, string $password): TestResponse
{
    return test()->post(route('login.store'), ['username' => $user->username, 'password' => $password]);
}

test('the account locks for 3 minutes after 3 wrong passwords in a row', function () {
    $this->freezeSecond();
    $user = User::factory()->create();

    tryLogin($user, 'wrong-1')->assertSessionHasErrors('username');
    tryLogin($user, 'wrong-2');
    expect($user->refresh()->isLocked())->toBeFalse();

    tryLogin($user, 'wrong-3')->assertSessionHasErrors('username');

    $user->refresh();
    expect($user->failed_login_attempts)->toBe(3)
        ->and($user->locked_until?->equalTo(now()->addMinutes(3)))->toBeTrue();
    $this->assertGuest();
});

test('a locked account is refused even with the right password', function () {
    $user = User::factory()->locked()->create();

    tryLogin($user, 'password')->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('the lock runs out on its own after 3 minutes', function () {
    $user = User::factory()->locked()->create();

    $this->travel(3)->minutes();
    $this->travel(1)->seconds();

    tryLogin($user, 'password');

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->failed_login_attempts)->toBe(0)
        ->and($user->locked_until)->toBeNull();
});

test('a wrong password after a lock runs out starts the count again', function () {
    $user = User::factory()->locked()->create();
    $this->travel(4)->minutes();

    tryLogin($user, 'wrong');

    $user->refresh();
    expect($user->failed_login_attempts)->toBe(1)
        ->and($user->isLocked())->toBeFalse();
});

test('a successful log-in clears the wrong-password count', function () {
    $user = User::factory()->create();

    tryLogin($user, 'wrong-1');
    tryLogin($user, 'wrong-2');
    tryLogin($user, 'password');

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->failed_login_attempts)->toBe(0)
        ->and($user->last_login_at)->not->toBeNull();
});

test('log-ins, wrong passwords and the lock go to the audit trail', function () {
    $user = User::factory()->create();

    tryLogin($user, 'wrong-1');
    tryLogin($user, 'wrong-2');
    tryLogin($user, 'wrong-3');

    $logs = AuditLog::query()->where('auditable_id', $user->id)->orderBy('id')->get();

    expect($logs->pluck('event')->all())->toBe([
        AuditEvent::LoginFailed,
        AuditEvent::LoginFailed,
        AuditEvent::LoginFailed,
        AuditEvent::Updated,
    ])
        ->and($logs->last()?->new_values)->toHaveKey('locked_until')
        ->and($logs->last()?->ip_address)->toBe('127.0.0.1');

    $this->travel(4)->minutes();
    tryLogin($user, 'password');

    expect(AuditLog::query()->where('event', AuditEvent::Login)->where('user_id', $user->id)->exists())->toBeTrue();
});

test('every failed log-in gets exactly the same answer, so nobody learns which usernames exist', function (Closure $username, string $password) {
    $answer = $this->from(route('login'))->followingRedirects()
        ->post(route('login.store'), ['username' => $username(), 'password' => $password]);

    $this->assertGuest();
    $answer->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('auth/Login')
        ->where('errors', ['username' => 'Wrong username or password. After 3 wrong tries in a row, an account locks for 3 minutes. Ask your administrator if you need help.'])
        ->where('status', null)
        ->missing('lock'));
})->with([
    'unknown username' => [fn () => 'nobody', 'password'],
    'wrong password' => [fn () => User::factory()->create()->username, 'wrong'],
    'the wrong password that locks it' => [fn () => User::factory()->create(['failed_login_attempts' => 2])->username, 'wrong'],
    'locked, wrong password' => [fn () => User::factory()->locked()->create()->username, 'wrong'],
    'locked, right password' => [fn () => User::factory()->locked()->create()->username, 'password'],
    'deactivated' => [fn () => User::factory()->deactivated()->create()->username, 'password'],
]);

test('the message follows the saved limits', function () {
    app(SystemSettingService::class)->set('login_max_attempts', 5);
    app(SystemSettingService::class)->set('login_lock_minutes', 1);

    tryLogin(User::factory()->create(), 'wrong')->assertSessionHasErrors([
        'username' => 'Wrong username or password. After 5 wrong tries in a row, an account locks for 1 minute. Ask your administrator if you need help.',
    ]);
});
