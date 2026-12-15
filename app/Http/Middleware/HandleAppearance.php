<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AppSettingService;
use App\Services\DisplaySettingService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    public function __construct(
        private DisplaySettingService $displaySettings,
        private AppSettingService $appSettings,
    ) {}

    /**
     * Share the display settings with app.blade.php, so the first HTML response
     * already has the right look and the page never flashes the wrong one.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Inertia visits return JSON and never render app.blade.php.
        if (! $request->header('X-Inertia')) {
            View::share([
                'display' => $this->displaySettings->for($request),
                'themeColor' => $this->appSettings->themeColor()->value,
            ]);
        }

        $response = $next($request);

        // Checked after the request, so logging in and saving a setting both update the cookie.
        // Logging out leaves it alone: the login page keeps the last look used in this browser.
        $user = $request->user();

        if ($user instanceof User) {
            $settings = $this->displaySettings->forUser($user);

            if ($settings !== $this->displaySettings->fromCookie($request)) {
                $response->headers->setCookie(
                    Cookie::make(DisplaySettingService::COOKIE, (string) json_encode($settings), 60 * 24 * 365),
                );
            }
        }

        return $response;
    }
}
