<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UserPasswordResetRequest extends FormRequest
{
    /**
     * The route already checks users.manage; this is a second lock.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::UsersManage) ?? false;
    }

    /**
     * No "confirm password" box: the admin sees the password in plain text so they can hand it over.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'max:255', Password::default()],
        ];
    }
}
