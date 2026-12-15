<?php

namespace App\Http\Requests\Settings;

use App\Enums\Appearance;
use App\Enums\Contrast;
use App\Enums\Motion;
use App\Enums\TextSize;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DisplaySettingsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'appearance' => ['required', Rule::enum(Appearance::class)],
            'text_size' => ['required', Rule::enum(TextSize::class)],
            'contrast' => ['required', Rule::enum(Contrast::class)],
            'motion' => ['required', Rule::enum(Motion::class)],
        ];
    }
}
