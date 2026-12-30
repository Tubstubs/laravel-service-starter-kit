<?php

namespace App\Providers;

use App\Models\User;
use App\Services\LoginService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureViews();
        $this->configureAuthentication();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request): Response => Inertia::render('auth/Login', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::confirmPasswordView(fn (): Response => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Check the password and lock the account after too many wrong ones in a row.
     * There is no "Remember me": a remember cookie would sign someone back in after the idle
     * timeout, so a posted "remember" is dropped before Fortify reads it.
     */
    private function configureAuthentication(): void
    {
        Fortify::authenticateUsing(function (Request $request): User {
            $request->request->remove('remember');

            $logins = $this->app->make(LoginService::class);
            $user = $logins->attempt($request) ?? throw $logins->failedException();
            $logins->recordLogin($user, $request);

            return $user;
        });
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $username = $request->string(Fortify::username())->value();
            $throttleKey = Str::transliterate(Str::lower($username).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });
    }
}
