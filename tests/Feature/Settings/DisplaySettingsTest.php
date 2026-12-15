<?php

use App\Models\User;
use App\Services\DisplaySettingService;

$picked = ['appearance' => 'dark', 'text_size' => 'large', 'contrast' => 'high', 'motion' => 'reduced'];

test('the appearance page opens', function () {
    $this->actingAs(User::factory()->create())->get('/settings/appearance')->assertOk();
});

test('guests cannot save display settings', function () use ($picked) {
    $this->put('/settings/appearance', $picked)->assertRedirect('/login');
});

test('display settings are saved with the account', function () use ($picked) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/settings/appearance')
        ->put('/settings/appearance', $picked)
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/appearance');

    expect(app(DisplaySettingService::class)->forUser($user->refresh()))->toBe($picked);
});

test('an unknown value is refused', function (string $setting) use ($picked) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put('/settings/appearance', [...$picked, $setting => 'neon'])
        ->assertSessionHasErrors($setting);

    expect($user->refresh()->appearance->value)->toBe('system');
})->with(['appearance', 'text_size', 'contrast', 'motion']);

test('the first page load already has the saved look', function () use ($picked) {
    $this->actingAs(User::factory()->create($picked))
        ->get('/dashboard')
        ->assertSee('data-text-size="large"', false)
        ->assertSee('class="dark high-contrast reduce-motion"', false);
});

test('the login page shows the last look used in this browser', function () use ($picked) {
    $this->withCookie(DisplaySettingService::COOKIE, json_encode($picked))
        ->get('/login')
        ->assertSee('data-text-size="large"', false)
        ->assertSee('class="dark high-contrast reduce-motion"', false);
});

test('a logged-in user never gets the look of the last person on a shared computer', function () use ($picked) {
    $this->actingAs(User::factory()->create())
        ->withCookie(DisplaySettingService::COOKIE, json_encode($picked))
        ->get('/dashboard')
        ->assertSee('data-text-size="default"', false)
        ->assertDontSee('high-contrast reduce-motion"', false)
        ->assertCookie(DisplaySettingService::COOKIE, json_encode([
            'appearance' => 'system', 'text_size' => 'default', 'contrast' => 'system', 'motion' => 'system',
        ]));
});

test('a broken cookie falls back to the defaults', function (string $cookie) {
    $this->withCookie(DisplaySettingService::COOKIE, $cookie)
        ->get('/login')
        ->assertOk()
        ->assertSee('data-text-size="default"', false);
})->with(['not json', '"text"', '{"text_size":"\"><script>"}', '{"text_size":["large"]}']);
