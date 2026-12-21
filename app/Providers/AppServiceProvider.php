<?php

namespace App\Providers;

use App\Listeners\AuthActivitySubscriber;
use App\Services\ActivityLogger;
use App\Services\ExhibitorContext;
use App\Services\SettingsService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingsService::class);
        $this->app->singleton(ActivityLogger::class);
        $this->app->scoped(ExhibitorContext::class);
    }

    public function boot(): void
    {
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Password::defaults(function () {
            // Easy for non-technical users to type, still not trivial: 8+ characters with letters and numbers.
            $rule = Password::min(8)->letters()->numbers();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        Event::subscribe(AuthActivitySubscriber::class);

        $this->configureRateLimiting();
    }

    private function configureRateLimiting(): void
    {
        $byUser = fn (Request $request) => (string) ($request->user()?->id ?: $request->ip());

        RateLimiter::for('leads', fn (Request $r) => Limit::perMinute(30)->by($byUser($r)));
        RateLimiter::for('ocr', fn (Request $r) => Limit::perMinute(20)->by($byUser($r)));
        RateLimiter::for('uploads', fn (Request $r) => Limit::perMinute(30)->by($byUser($r)));
        RateLimiter::for('exports', fn (Request $r) => Limit::perMinute(5)->by($byUser($r)));
        RateLimiter::for('webhooks', fn (Request $r) => Limit::perMinute(600)->by($r->ip()));
    }
}
