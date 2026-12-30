<?php

use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

const MODULE_PAGES = [
    '/categories', '/categories/export/excel', '/admin/users', '/admin/roles',
    '/admin/audit-trail', '/admin/audit-trail/export/excel', '/admin/security-settings', '/admin/theme-color',
];

/**
 * Which pages each role opens. Add a row per role and a page to MODULE_PAGES per module page as the app grows,
 * so the whole access matrix is read in one place.
 *
 * @return array<string, array{string, list<string>}>
 */
function moduleAccess(): array
{
    return [
        'Super Admin' => [RoleService::SUPER_ADMIN, MODULE_PAGES],
        'Staff' => ['Staff', ['/categories', '/categories/export/excel']],
        'a role with no permissions' => ['Guest', []],
    ];
}

test('each role opens only the pages in the matrix', function (string $role, array $allowed) {
    $user = User::factory()->create()->assignRole(Role::findOrCreate($role));

    foreach (MODULE_PAGES as $url) {
        $this->actingAs($user)
            ->get($url)
            ->assertStatus(in_array($url, $allowed, true) ? 200 : 403);
    }
})->with(moduleAccess());

test('guests are sent to the login page', function () {
    $this->get('/categories')->assertRedirect('/login');
});
