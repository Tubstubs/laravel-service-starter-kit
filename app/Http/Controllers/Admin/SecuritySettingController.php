<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SecuritySettingRequest;
use App\Models\User;
use App\Services\SessionService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Super Admin's security settings: how long someone can be idle before they are signed out.
 */
class SecuritySettingController extends Controller
{
    public function edit(SessionService $sessions): Response
    {
        return Inertia::render('admin/security/Settings', [
            'session_timeout_minutes' => $sessions->timeoutMinutes(),
            'default_minutes' => SessionService::DEFAULT_TIMEOUT_MINUTES,
            'min_minutes' => SessionService::MIN_TIMEOUT_MINUTES,
            'max_minutes' => SessionService::MAX_TIMEOUT_MINUTES,
            'warning_minutes' => intdiv(SessionService::WARNING_SECONDS, 60),
        ]);
    }

    public function update(SecuritySettingRequest $request, SessionService $sessions, #[CurrentUser] User $user): RedirectResponse
    {
        $sessions->updateTimeout($request->integer('session_timeout_minutes'), $user, $request);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Security settings saved.']);

        return back();
    }
}
