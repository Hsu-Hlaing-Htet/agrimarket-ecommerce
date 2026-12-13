<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

final class DemoAccounts
{
    private static ?string $passwordHash = null;

    public static function guard(): void
    {
        if (! app()->environment('local') || config('mail.default') !== 'log') {
            throw new RuntimeException('Demo seeding requires APP_ENV=local and MAIL_MAILER=log.');
        }
    }

    public static function password(): string
    {
        self::guard();
        return self::$passwordHash ??= Hash::make('p@ssword');
    }

    public static function email(string $role, int $number): string
    {
        return sprintf('demo.%s.%03d@agrimarket.example.test', strtolower($role), $number);
    }

    public static function create(string $role, int $number, array $overrides = []): User
    {
        self::guard();
        $email = self::email($role, $number);
        $existing = User::where('email', $email)->first();
        if ($existing) {
            if ($existing->role !== $role) {
                throw new RuntimeException('A reserved demo email belongs to another role. No data was overwritten.');
            }

            if (! Hash::check('p@ssword', $existing->password) || Hash::needsRehash($existing->password)) {
                User::withoutTimestamps(fn () => $existing->forceFill([
                    'password' => self::password(),
                ])->saveQuietly());
            }

            return $existing;
        }

        return User::factory()->demo($role, $number)->create(array_merge($overrides, [
            'password' => self::password(),
        ]));
    }
}
