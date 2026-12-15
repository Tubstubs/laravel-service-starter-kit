<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        // These accounts all use the password "password", so they never exist on a real server.
        if (! app()->isLocal()) {
            $this->command->info('No users created. Run "php artisan app:create-super-admin" to add the first one.');

            return;
        }

        User::factory()->create([
            'name' => 'Super Admin',
            'username' => 'admin',
            'email' => null,
        ])->assignRole('Super Admin');

        User::factory()->create([
            'name' => 'Demo Staff',
            'username' => 'staff',
        ])->assignRole('Staff');

        $this->call(CategorySeeder::class);
    }
}
