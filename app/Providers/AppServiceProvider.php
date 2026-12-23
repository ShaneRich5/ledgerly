<?php

namespace App\Providers;

use App\Enums\Permission;
use App\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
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
        $this->configureDefaults();
        $this->definePermissionAbilities();
        $this->configureRateLimiting();
    }

    /**
     * Limits for the endpoints that cost money or can be hit anonymously.
     *
     * - `puck-ai`: every call to the AI proxy is billed to the account's Puck
     *   Cloud key, and anyone can register, so each user gets a per-minute and
     *   a daily allowance.
     * - `public-pages`: business pages are open to everyone and each one runs
     *   several queries, so a single IP can't flood the database.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('puck-ai', fn (Request $request): array => [
            Limit::perMinute(config()->integer('services.puck.requests_per_minute'))
                ->by('minute|'.$request->user()?->getAuthIdentifier()),
            Limit::perDay(config()->integer('services.puck.requests_per_day'))
                ->by('day|'.$request->user()?->getAuthIdentifier()),
        ]);

        RateLimiter::for('public-pages', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));
    }

    /**
     * Make every business permission checkable by name, such as
     * Gate::allows('organization.update', $organization), so the frontend's
     * permission map goes through the Gate like every other check.
     */
    protected function definePermissionAbilities(): void
    {
        foreach (Permission::cases() as $permission) {
            Gate::define(
                $permission->value,
                fn (User $user, Organization $organization): bool => $organization->membershipFor($user)?->hasPermission($permission) ?? false,
            );
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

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
