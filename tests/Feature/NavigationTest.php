<?php

use App\Models\User;
use App\Services\NavigationService;
use App\Services\RoleService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('the sidebar lists only the pages a role may open, and each one opens', function (string $role, array $pages) {
    $user = User::factory()->withRole($role)->create();
    $items = app(NavigationService::class)->sidebarFor($user);

    expect(array_column($items, 'key'))->toBe($pages);

    foreach ($items as $item) {
        $this->actingAs($user)->get($item['url'])->assertOk();
    }
})->with([
    'Super Admin' => [RoleService::SUPER_ADMIN, ['overview', 'categories', 'users', 'roles', 'audit-trail', 'security-settings', 'theme-color']],
    'Staff' => ['Staff', ['overview', 'categories']],
]);
