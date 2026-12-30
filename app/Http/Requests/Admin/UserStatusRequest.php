<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UserStatusRequest extends FormRequest
{
    /**
     * The route already checks users.manage. Deactivating also goes through UserPolicy::deactivate.
     */
    public function authorize(): Response
    {
        if (! $this->boolean('is_active')) {
            return Gate::inspect('deactivate', $this->route('user'));
        }

        return $this->user()?->can(Permission::UsersManage) ? Response::allow() : Response::deny();
    }

    /**
     * Every status change keeps a reason in the audit log.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Write why, so the audit log shows it.',
            'reason.max' => 'Keep the reason under 500 characters.',
        ];
    }
}
