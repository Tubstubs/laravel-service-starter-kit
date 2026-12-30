<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AuditEvent;
use App\Enums\ThemeColor;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ThemeColorRequest;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SystemSettingService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ThemeColorController extends Controller
{
    /**
     * The page where the Super Admin picks the theme color.
     */
    public function edit(): Response
    {
        return Inertia::render('admin/theme-color/Edit');
    }

    /**
     * The Super Admin changes the theme color for everyone.
     */
    public function update(ThemeColorRequest $request, SystemSettingService $systemSettings, AuditLogService $audit, #[CurrentUser] User $user): RedirectResponse
    {
        $color = $request->enum('theme_color', ThemeColor::class) ?? ThemeColor::Blue;

        $old = $systemSettings->themeColor();
        $setting = $systemSettings->setThemeColor($color, $user);

        if ($old !== $color) {
            $audit->recordNow(AuditEvent::Updated, $setting, ['theme_color' => $old->value], ['theme_color' => $color->value]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => "Theme color changed to {$color->value} for everyone.",
        ]);

        return back();
    }
}
