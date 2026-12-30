<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Services\SessionService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SecuritySettingRequest extends FormRequest
{
    /**
     * The route already checks app-settings.manage; this is a second lock.
     */
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::AppSettingsManage) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'session_timeout_minutes' => [
                'required',
                'integer',
                'between:'.SessionService::MIN_TIMEOUT_MINUTES.','.SessionService::MAX_TIMEOUT_MINUTES,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'session_timeout_minutes' => 'Enter a whole number of minutes from '.SessionService::MIN_TIMEOUT_MINUTES.' to '.SessionService::MAX_TIMEOUT_MINUTES.'.',
        ];
    }
}
