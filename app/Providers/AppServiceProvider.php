<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use LogicException;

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
        $this->validateProductionConfiguration();

        RateLimiter::for('central_auth-auth', function (Request $request) {
            return Limit::perMinute((int) config('central_auth.rate_limits.auth_per_minute'))
                ->by($request->ip());
        });

        RateLimiter::for('central_auth-api', function (Request $request) {
            $identity = $request->user()?->central_auth_id ?: $request->ip();

            return Limit::perMinute((int) config('central_auth.rate_limits.api_per_minute'))
                ->by((string) $identity);
        });
    }

    private function validateProductionConfiguration(): void
    {
        if (! app()->environment('production')) {
            return;
        }

        if (config('app.debug')) {
            throw new LogicException('APP_DEBUG must be false in production.');
        }

        if (! config('central_auth.client_id') || ! config('central_auth.client_secret')) {
            throw new LogicException('Central Auth client credentials must be configured in production.');
        }

        $baseUrl = (string) config('central_auth.base_url');
        if (! str_starts_with($baseUrl, 'https://')) {
            throw new LogicException('CENTRAL_AUTH_API_URL must use HTTPS in production.');
        }

        if (! config('central_auth.verify_tls')) {
            throw new LogicException('Central Auth TLS verification must be enabled in production.');
        }

        if (\in_array('*', (array) config('cors.allowed_origins'), true)) {
            throw new LogicException('CORS_ALLOWED_ORIGINS must not contain a wildcard in production.');
        }
    }
}
