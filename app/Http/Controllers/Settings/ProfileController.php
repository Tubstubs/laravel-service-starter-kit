<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, #[CurrentUser] User $user, AuditLogService $audit): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $user->fill($validated);

        $user->save();
        $audit->recordSaved(AuditEvent::Updated, $user);

        return to_route('profile.edit');
    }
}
