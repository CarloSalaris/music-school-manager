<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        // Outside production, fail loudly on lazy loading (N+1), on attributes
        // silently dropped by $fillable and on reading columns never selected
        Model::shouldBeStrict(! $this->app->isProduction());

        // Editing your own account asks for the current password: cap the
        // guesses. An admin editing someone else is not limited.
        RateLimiter::for('own-account', fn (Request $request) => (string) $request->user()->getKey() === (string) $request->route('user')
            ? Limit::perMinute(5)->by($request->user()->getKey())
            : Limit::none());
    }
}
