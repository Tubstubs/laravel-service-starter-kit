<?php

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
