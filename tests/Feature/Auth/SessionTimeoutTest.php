<?php

use App\Enums\AuditEvent;
use App\Http\Middleware\ApplySessionTimeout;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\RoleService;
use App\Services\SessionService;
use App\Services\SystemSettingService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Routing\Router;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('the session timeout is 30 minutes until the Super Admin changes it', function () {
    $this->actingAs(User::factory()->withRole(RoleService::SUPER_ADMIN)->create())
        ->get('/admin/security-settings')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/security/Settings')
            ->where('session_timeout_minutes', 30)
            ->where('min_minutes', 15)
            ->where('max_minutes', 480)
            ->where('sessionTimeout', ['minutes' => 30, 'warning_seconds' => 120]));
});

test('the Super Admin changes the session timeout, and the change is audited', function () {
    $admin = User::factory()->withRole(RoleService::SUPER_ADMIN)->create();

    $this->actingAs($admin)
        ->put('/admin/security-settings', ['session_timeout_minutes' => 45])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(app(SessionService::class)->timeoutMinutes())->toBe(45);

    $log = AuditLog::query()->where('event', AuditEvent::Updated)->sole();
    expect($log->user_id)->toBe($admin->id)
        ->and($log->old_values)->toBe(['session_timeout_minutes' => 30])
        ->and($log->new_values)->toBe(['session_timeout_minutes' => 45]);
});

test('a session timeout outside 15 to 480 minutes is refused', function (mixed $minutes) {
    $this->actingAs(User::factory()->withRole(RoleService::SUPER_ADMIN)->create())
        ->put('/admin/security-settings', ['session_timeout_minutes' => $minutes])
        ->assertSessionHasErrors(['session_timeout_minutes' => 'Enter a whole number of minutes from 15 to 480.']);

    expect(app(SessionService::class)->timeoutMinutes())->toBe(30);
})->with([14, 481, 'thirty', null]);

test('only the Super Admin can open or change the security settings', function () {
    $user = User::factory()->withRole('Staff')->create();

    $this->actingAs($user)->get('/admin/security-settings')->assertForbidden();
    $this->actingAs($user)->put('/admin/security-settings', ['session_timeout_minutes' => 60])->assertForbidden();
});

test('the stored timeout becomes the session lifetime, set before the session opens', function () {
    app(SessionService::class)->updateTimeout(60, User::factory()->create(), request());

    $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();

    expect(config('session.lifetime'))->toBe(60);

    $middleware = app(Router::class)->gatherRouteMiddleware(Route::getRoutes()->getByName('dashboard'));

    expect(array_search(ApplySessionTimeout::class, $middleware, true))
        ->toBeLessThan(array_search(StartSession::class, $middleware, true));
});

test('a stored timeout outside the range is held to it', function () {
    app(SystemSettingService::class)->set('session_timeout_minutes', 5);

    expect(app(SessionService::class)->timeoutMinutes())->toBe(15);
});

test('keep-alive answers a signed-in page and refuses a guest', function () {
    $this->actingAs(User::factory()->create())->getJson('/session/keep-alive')->assertNoContent();

    auth()->logout();

    $this->getJson('/session/keep-alive')->assertUnauthorized();
});

test('when the countdown ends the user is signed out, told why, and it is audited', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/session/expire')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'You were signed out after 30 minutes without activity.');

    $this->assertGuest();

    expect(AuditLog::query()->where('event', AuditEvent::Logout)->where('auditable_id', $user->id)->exists())->toBeTrue();
});

test('logging in never sets a remember cookie, so the idle timeout holds after the tab closes', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
        'remember' => 'on',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertCookieMissing(auth()->guard('web')->getRecallerName());
});
