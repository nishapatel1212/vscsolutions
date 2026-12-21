<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Live chat (public, unauthenticated) — keyed by IP for starting a
        // new conversation (there's no token yet), and by the conversation's
        // own visitor_token for sending/polling an existing one so one
        // visitor can't be starved by another sharing the same IP/NAT.
        RateLimiter::for('chat-start', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('chat-send', function (Request $request) {
            return Limit::perMinute(20)->by($request->route('token') ?: $request->ip());
        });

        RateLimiter::for('chat-poll', function (Request $request) {
            return Limit::perMinute(30)->by($request->route('token') ?: $request->ip());
        });

        // Server-to-server lead webhook — a single sending server (the
        // marketing site's host), so IP is a fine key.
        RateLimiter::for('lead-webhook', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
