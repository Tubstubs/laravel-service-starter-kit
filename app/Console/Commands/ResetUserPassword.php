<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\RoleService;
use App\Services\UserService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class ResetUserPassword extends Command
{
    protected $signature = 'app:reset-password {username}';

    protected $description = 'Set a new password for a Super Admin account (recovery when locked out)';

    public function handle(UserService $users): int
    {
        $user = User::query()->where('username', $this->stringArgument('username'))->first();

        if ($user === null) {
            $this->error('No user with that username.');

            return self::FAILURE;
        }

        if (! $user->hasRole(RoleService::SUPER_ADMIN)) {
            $this->error('This command only resets Super Admin accounts. Reset other users on the Users page.');

            return self::FAILURE;
        }

        $password = $this->secret('New password');

        if (! is_string($password)) {
            $this->error('No password was typed.');

            return self::FAILURE;
        }

        $validator = Validator::make(['password' => $password], [
            'password' => ['required', Password::defaults()],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first('password'));

            return self::FAILURE;
        }

        $users->resetPassword($user, $password);
        $this->info("Password changed for {$user->username}. Give it to them in person, not by chat.");

        return self::SUCCESS;
    }

    private function stringArgument(string $key): string
    {
        $value = $this->argument($key);

        return is_string($value) ? $value : '';
    }
}
