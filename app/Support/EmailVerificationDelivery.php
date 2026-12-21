<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

class EmailVerificationDelivery
{
    public static function remainingSeconds(User $user): int
    {
        $key = self::key($user);

        return RateLimiter::tooManyAttempts($key, 1) ? RateLimiter::availableIn($key) : 0;
    }

    public static function send(User $user): void
    {
        $user->sendEmailVerificationNotification();
        self::recordSent($user);
    }

    public static function recordSent(User $user): void
    {
        RateLimiter::hit(self::key($user), 60);
    }

    private static function key(User $user): string
    {
        return 'email-verification:'.$user->getKey().':'.hash('sha256', $user->getEmailForVerification());
    }
}
