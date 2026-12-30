<?php

use App\Models\User;
use App\Services\RoleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

/**
 * Which pages each role opens. Add a row per role and a column per module page as the app grows,
 * so the whole access matrix is read in one place.
 *
 * @return array<string, array{string, list<string>}>
 */
function moduleAccess(): array
{
    return [
        'Super Admin' => [RoleService::SUPER_ADMIN, ['/categories', '/admin/users', '/admin/roles']],
        'Staff' => ['Staff', ['/categories']],
        'a role with no permissions' => ['Guest', []],
    ];
}

test('each role opens only the pages in the matrix', function (string $role, array $allowed) {
    $user = User::factory()->create()->assignRole(Role::findOrCreate($role));

    foreach (['/categories', '/admin/users', '/admin/roles'] as $url) {
        $this->actingAs($user)
            ->get($url)
            ->assertStatus(in_array($url, $allowed, true) ? 200 : 403);
    }
})->with(moduleAccess());

test('guests are sent to the login page', function () {
    $this->get('/categories')->assertRedirect('/login');
});
