<?php

namespace App\Providers;

use App\Models\User;
use App\Services\RoleService;
use App\Services\SystemSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Settings are read on every page (theme color, session timeout): load them once per request.
        $this->app->scoped(SystemSettingService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // The Super Admin passes every permission check. A rule about one user account (UserPolicy) still
        // applies, so they can't deactivate themselves or the last Super Admin.
        Gate::before(function (User $user, string $ability, array $arguments = []): ?bool {
            $isAboutAnAccount = ($arguments[0] ?? null) instanceof User;

            return ! $isAboutAnAccount && $user->hasRole(RoleService::SUPER_ADMIN) ? true : null;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // A page that forgets with() fails here and in the tests, not as a slow page on the real server.
        Model::preventLazyLoading(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
