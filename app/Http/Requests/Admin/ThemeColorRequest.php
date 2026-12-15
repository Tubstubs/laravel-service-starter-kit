<?php

namespace App\Http\Requests\Admin;

use App\Enums\ThemeColor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ThemeColorRequest extends FormRequest
{
    /**
     * The route already checks app-settings.manage; this is a second lock.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('app-settings.manage') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'theme_color' => ['required', Rule::enum(ThemeColor::class)],
        ];
    }
}
