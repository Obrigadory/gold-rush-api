<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpFoundation\Response;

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
        RateLimiter::for('login', function (Request $request) {
            $email = mb_strtolower(trim((string) $request->input('email')));
            $ip = $request->ip();

            return [
                Limit::perMinute(5)
                    ->by('login:'.$ip.':'.$email)
                    ->after(fn (Response $response) => $response->getStatusCode() === 401),

                Limit::perMinute(30)
                    ->by('login-ip:'.$ip)
                    ->after(fn (Response $response) => $response->getStatusCode() === 401),
            ];
        });
    }
}
