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
        foreach ([\App\Models\Payment::class, \App\Models\DeliveryAssignment::class,
            \App\Models\KycSubmission::class, \App\Models\Review::class,
            \App\Models\CustomerFeedback::class, \App\Models\User::class] as $model) {
            $model::observe(\App\Observers\MarketplaceNotificationObserver::class);
        }

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event): void {
            if ($event->guard === 'web' && request()->hasSession()) {
                request()->session()->put('access_generation', $event->user->accessGeneration());
            }
        });

        RateLimiter::for('login', function (Request $request): Limit {
            $submittedEmail = $request->input('email');
            $email = is_string($submittedEmail) ? mb_strtolower(trim($submittedEmail)) : '';

            return Limit::perMinute(5)->by(hash('sha256', $request->ip().'|'.$email));
        });
    }
}
