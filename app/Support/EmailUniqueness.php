<?php

namespace App\Support;

use Illuminate\Database\QueryException;

final class EmailUniqueness
{
    public const MESSAGE = 'This email address is already registered.';

    public static function isConflict(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'users_email_unique')
            || str_contains($message, 'users.email');
    }
}
