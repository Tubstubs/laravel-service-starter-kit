<?php

use App\Models\User;
use App\Services\SystemSettingService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('the theme color is blue until someone changes it', function () {
    $this->get('/login')->assertSee('data-theme-color="blue"', false);
});

test('the super admin changes the theme color for everyone', function () {
    $admin = User::factory()->create()->assignRole('Super Admin');

    $this->actingAs($admin)
        ->from('/settings/appearance')
        ->put('/admin/theme-color', ['theme_color' => 'teal'])
        ->assertSessionHasNoErrors()
        ->assertRedirect('/settings/appearance');

    $this->actingAs(User::factory()->create()->assignRole('Staff'))
        ->get('/dashboard')
        ->assertSee('data-theme-color="teal"', false);

    auth()->logout();

    $this->get('/login')->assertSee('data-theme-color="teal"', false);
});

test('other roles cannot change the theme color', function (string $role) {
    $this->actingAs(User::factory()->create()->assignRole($role))
        ->put('/admin/theme-color', ['theme_color' => 'teal'])
        ->assertForbidden();

    expect(app(SystemSettingService::class)->themeColor()->value)->toBe('blue');
})->with(['Staff']);

test('guests cannot change the theme color', function () {
    $this->put('/admin/theme-color', ['theme_color' => 'teal'])->assertRedirect('/login');
});

test('a color outside the four is refused', function () {
    $this->actingAs(User::factory()->create()->assignRole('Super Admin'))
        ->put('/admin/theme-color', ['theme_color' => '#ff0000'])
        ->assertSessionHasErrors('theme_color');
});
