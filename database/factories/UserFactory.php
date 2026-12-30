<?php

namespace Database\Factories;

use App\Models\User;
use App\Services\LoginService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * An account locked by too many wrong passwords in a row.
     */
    public function locked(): static
    {
        return $this->state(fn (): array => [
            'failed_login_attempts' => LoginService::DEFAULT_MAX_ATTEMPTS,
            'locked_until' => now()->addMinutes(LoginService::DEFAULT_LOCK_MINUTES),
        ]);
    }

    /**
     * A deactivated account: refused at login until the Super Admin turns it back on.
     */
    public function deactivated(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }

    /**
     * Give the user a role. The roles must be seeded first (RolesAndPermissionsSeeder).
     */
    public function withRole(string $role): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role));
    }
}
