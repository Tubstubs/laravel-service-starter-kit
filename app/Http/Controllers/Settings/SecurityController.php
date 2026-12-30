<?php

namespace App\Http\Controllers\Settings;

use App\Enums\AuditEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SecurityController extends Controller
{
    /**
     * Show the user's security settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Security');
    }

    /**
     * Update the user's password.
     */
    public function update(PasswordUpdateRequest $request, #[CurrentUser] User $user, AuditLogService $audit): RedirectResponse
    {
        $user->update([
            'password' => $request->string('password')->value(),
        ]);
        $audit->recordSaved(AuditEvent::Updated, $user, 'Password changed by the user.');

        return back();
    }
}
