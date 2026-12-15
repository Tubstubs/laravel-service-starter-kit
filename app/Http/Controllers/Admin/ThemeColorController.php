<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ThemeColor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ThemeColorRequest;
use App\Services\AppSettingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ThemeColorController extends Controller
{
    /**
     * The Super Admin changes the theme color for everyone.
     */
    public function update(ThemeColorRequest $request, AppSettingService $appSettings): RedirectResponse
    {
        $color = $request->enum('theme_color', ThemeColor::class) ?? ThemeColor::Blue;

        $appSettings->setThemeColor($color);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Theme color changed to {$color->value} for everyone.",
        ]);

        return back();
    }
}
