<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateSuperAdmin extends Command
{
    use PasswordValidationRules, ProfileValidationRules;

    protected $signature = 'app:create-super-admin';

    protected $description = 'Create a Super Admin account (first step on a real server, after seeding)';

    public function handle(UserService $users): int
    {
        $input = [
            'name' => $this->ask('Name'),
            'username' => $this->ask('Username'),
            'email' => $this->ask('Email (optional, press Enter to skip)') ?: null,
            'password' => $this->secret('Password'),
            'password_confirmation' => $this->secret('Confirm password'),
        ];

        $validator = Validator::make($input, [
            ...$this->profileRules(),
            'username' => ['required', 'string', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $validated = $validator->safe();

        $user = $users->createSuperAdmin(
            $validated->string('name')->toString(),
            $validated->string('username')->toString(),
            $validated->filled('email') ? $validated->string('email')->toString() : null,
            $validated->string('password')->toString(),
        );
        $this->info("Super Admin {$user->username} created. Log in with that username.");

        return self::SUCCESS;
    }
}
