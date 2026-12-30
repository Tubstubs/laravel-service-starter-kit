<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use App\Services\DisplaySettingService;
use App\Services\NavigationService;
use App\Services\SessionService;
use App\Services\SystemSettingService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'can' => $user === null ? [] : collect(Permission::cases())->mapWithKeys(fn (Permission $permission): array => [
                    $permission->value => $user->can($permission),
                ])->all(),
            ],
            // The sidebar's pages: only the ones this user may open.
            'nav' => fn () => $user === null ? [] : app(NavigationService::class)->sidebarFor($user),
            'display' => fn () => app(DisplaySettingService::class)->for($request),
            'themeColor' => fn () => app(SystemSettingService::class)->themeColor()->value,
            // The countdown to signing out someone who stopped using the app.
            'sessionTimeout' => fn () => $user === null ? null : app(SessionService::class)->timeoutForPage(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
