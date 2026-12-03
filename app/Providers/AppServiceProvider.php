<?php

namespace App\Providers;

use App\Models\Chat;
use App\Models\Scheme;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\Response;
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

        RateLimiter::for('chat-updates', fn (Request $request): Limit => Limit::perMinutes(5, 3)
            ->by((string) $request->user()?->getAuthIdentifier()));

        Gate::define('access-chat', fn (User $user, Chat $chat): Response => (
            $user->isSupportStaff() || ($user->hasRole('client') && $chat->client_id === $user->id)
        )
            ? Response::allow()
            : Response::denyAsNotFound());

        Gate::define(
            'update-scheme',
            function (User $user, Scheme $scheme) {
                return $user->id === $scheme->user_id;
            }
        );
        Gate::define('place-orders', fn (User $user): bool => $user->hasRole('client'));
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
