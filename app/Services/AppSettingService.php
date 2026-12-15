<?php

namespace App\Services;

use App\Enums\ThemeColor;
use App\Models\AppSetting;

class AppSettingService
{
    /**
     * The color everyone sees, the login page included. Blue until the Super Admin picks another.
     */
    public function themeColor(): ThemeColor
    {
        $value = AppSetting::query()->whereKey('theme_color')->value('value');

        return (is_string($value) ? ThemeColor::tryFrom($value) : null) ?? ThemeColor::Blue;
    }

    public function setThemeColor(ThemeColor $color): void
    {
        AppSetting::query()->updateOrCreate(['key' => 'theme_color'], ['value' => $color->value]);
    }
}
