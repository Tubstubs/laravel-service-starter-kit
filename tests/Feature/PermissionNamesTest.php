<?php

use App\Enums\Permission as PermissionName;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\Models\Permission;

test('every permission is named <module>.<action> in kebab-case', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $names = Permission::query()->pluck('name');

    expect($names)->not->toBeEmpty();

    foreach ($names as $name) {
        expect($name)->toMatch('/^[a-z]+(-[a-z]+)*\.[a-z]+(-[a-z]+)*$/');
    }
});

test('the frontend permission names match the Permission enum', function () {
    preg_match_all("/^\s+'([a-z.-]+)',$/m", (string) file_get_contents(resource_path('js/types/permissions.ts')), $matches);

    expect($matches[1])->toBe(array_column(PermissionName::cases(), 'value'));
});
