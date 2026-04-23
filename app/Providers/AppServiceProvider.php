<?php

namespace App\Providers;

use App\Domains\Bot\Models\Bot;
use App\Domains\Site\Models\Site;
use App\Policies\BotPolicy;
use App\Policies\SitePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Bot::class, BotPolicy::class);
        Gate::policy(Site::class, SitePolicy::class);

        // Prevent widget throttling from hard-failing when Redis is unavailable in local setups.
        config(['cache.limiter' => env('RATE_LIMITER_STORE', 'array')]);

        RateLimiter::for('widget', function ($request) {
            return Limit::perMinute((int) env('WIDGET_API_RATE_LIMIT', 60))
                ->by($request->ip());
        });

        RateLimiter::for('admin', function ($request) {
            return Limit::perMinute((int) env('ADMIN_API_RATE_LIMIT', 120))
                ->by($request->user()?->id ?: $request->ip());
        });
    }
}
