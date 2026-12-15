<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Spatie\Permission\Models\Role;

test('outside local the seeder creates the roles but no users', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Role::where('name', 'Super Admin')->exists())->toBeTrue()
        ->and(User::count())->toBe(0);
});

test('locally the seeder creates the admin, a demo staff user and example categories', function () {
    $this->app['env'] = 'local';

    $this->seed(DatabaseSeeder::class);

    expect(User::where('username', 'admin')->sole()->hasRole('Super Admin'))->toBeTrue()
        ->and(User::count())->toBe(2);
});
