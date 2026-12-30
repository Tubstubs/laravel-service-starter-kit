<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What adding a user and editing one share: the Super Admin only, and the same rules and
 * messages for name, username and email. The email is optional: people log in with a username.
 */
abstract class UserAccountRequest extends FormRequest
{
    /**
     * The route already checks users.manage; this is a second lock.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::UsersManage) ?? false;
    }

    /**
     * Login looks usernames up in lowercase, so they are saved that way.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => mb_strtolower(trim($this->string('username')->value())),
            'email' => $this->string('email')->trim()->value() ?: null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function detailRules(?User $ignore = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9._-]+$/', Rule::unique(User::class)->ignore($ignore)],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($ignore)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Enter the person\'s name.',
            'username.required' => 'Enter a username.',
            'username.regex' => 'Use only letters, numbers, dots, dashes and underscores in the username.',
            'username.unique' => 'Another account already uses this username.',
            'email.email' => 'Enter a valid email address, like ana@example.com.',
            'email.unique' => 'Another account already uses this email.',
        ];
    }

    /**
     * @return array{name: string, username: string, email: string|null}
     */
    public function details(): array
    {
        return [
            'name' => $this->string('name')->trim()->value(),
            'username' => $this->string('username')->value(),
            'email' => $this->filled('email') ? $this->string('email')->value() : null,
        ];
    }
}
