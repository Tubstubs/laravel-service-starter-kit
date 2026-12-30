<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DisplaySettingsRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AppearanceController extends Controller
{
    /**
     * Show the display settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Appearance');
    }

    /**
     * Save the display settings with the user's account.
     */
    public function update(DisplaySettingsRequest $request, #[CurrentUser] User $user, AuditLogService $audit): RedirectResponse
    {
        /** @var array<string, string> $validated */
        $validated = $request->validated();

        $user->update($validated);
        $audit->recordSaved(AuditEvent::Updated, $user);

        return back();
    }
}
