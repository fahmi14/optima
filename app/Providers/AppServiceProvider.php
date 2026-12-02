<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        $appUrl = config('app.url');
        if ($appUrl && !$this->app->runningInConsole()) {
            $parsed = parse_url($appUrl);
            if (!empty($parsed['path']) && $parsed['path'] !== '/') {
                URL::forceRootUrl(rtrim($appUrl, " \t\n\r\0\x0B/."));
            }
            if (
                ($parsed['scheme'] ?? null) === 'https'
                || request()->isSecure()
                || request()->header('X-Forwarded-Proto') === 'https'
            ) {
                URL::forceScheme('https');
            }
        }
    }
}
