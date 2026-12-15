<?php

namespace App\Http\Middleware;

use App\Services\AppSettingService;
use App\Services\DisplaySettingService;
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
                'can' => $user === null ? [] : collect([
                    'categories.view',
                    'categories.manage',
                    'users.manage',
                    'roles.manage',
                    'app-settings.manage',
                ])->mapWithKeys(fn (string $permission): array => [
                    $permission => $user->can($permission),
                ])->all(),
            ],
            'display' => fn () => app(DisplaySettingService::class)->for($request),
            'themeColor' => fn () => app(AppSettingService::class)->themeColor()->value,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
