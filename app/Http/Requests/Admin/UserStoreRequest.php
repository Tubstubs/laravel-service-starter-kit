<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserStoreRequest extends UserAccountRequest
{
    /**
     * No "confirm password" box: the admin sees the password in plain text so they can hand it over.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->detailRules(),
            'role' => ['required', 'string', Rule::exists(Role::class, 'name')],
            'password' => ['required', 'string', 'max:255', Password::default()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'role.required' => 'Choose a role.',
            'role.exists' => 'Choose one of the roles in the list.',
            'password.required' => 'Type a password or generate one.',
        ];
    }
}
