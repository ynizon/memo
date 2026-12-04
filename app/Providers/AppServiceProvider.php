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
        // In production, the links use APP_URL (ex: https://memo.gameandme.fr), even when the reverse proxy
        // sends the internal address of the container
        $url = (string) config('app.url');
        if ($this->app->environment('production') && $url !== '' && !str_contains($url, 'localhost')) {
            URL::forceRootUrl($url);
            if (str_starts_with($url, 'https://')) {
                URL::forceScheme('https');
            }
        }
    }
}
