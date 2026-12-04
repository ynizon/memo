<?php

namespace App\Providers;

use Illuminate\Http\Middleware\TrustProxies;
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
        // Trusted reverse proxies: TRUSTED_PROXIES="10.0.3.0/24 172.16.0.0/12 127.0.0.1", all by default
        $proxies = trim((string) config('app.trusted_proxies', '*'));
        if ($proxies !== '' && $proxies !== '*') {
            TrustProxies::at(preg_split('/[\s,]+/', $proxies));
        }

        // In production, the links use APP_URL (ex: https://memo.gameandme.fr), even when the reverse proxy
        // sends the internal address of the container
        $url = (string) config('app.url');
        if ($this->app->environment('production') && $url !== '' && !str_contains($url, 'localhost')) {
            URL::forceRootUrl($url);
            if (str_starts_with($url, 'https://')) {
                URL::forceScheme('https');
                // The QNAP reverse proxy does not send X-Forwarded-Proto: without this, the redirections
                // to the previous page (failed login, validation errors...) go to http
                $this->app['request']->server->set('HTTPS', 'on');
            }
        }
    }
}
