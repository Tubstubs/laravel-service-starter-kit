<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Services\RoleService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/**
 * Used for both add and edit on the Roles page.
 */
class RoleRequest extends FormRequest
{
    /**
     * The route already checks roles.manage; this is a second lock.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::RolesManage) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => [
                'required', 'string', 'max:100',
                Rule::notIn([RoleService::SUPER_ADMIN]),
                Rule::unique(Role::class, 'name')->ignore($role instanceof Role ? $role->id : null),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::enum(Permission::class)->only(Permission::assignable())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.not_in' => 'That name is kept for the Super Admin.',
            'permissions.*' => 'One of the ticked permissions does not exist.',
        ];
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        /** @var array<int, string> $permissions */
        $permissions = $this->array('permissions');

        return array_values(array_unique($permissions));
    }
}
