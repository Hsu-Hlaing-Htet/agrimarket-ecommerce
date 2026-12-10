<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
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
        RateLimiter::for('login', function (Request $request): Limit {
            $submittedEmail = $request->input('email');
            $email = is_string($submittedEmail) ? mb_strtolower(trim($submittedEmail)) : '';

            return Limit::perMinute(5)->by(hash('sha256', $request->ip().'|'.$email));
        });
    }
}
