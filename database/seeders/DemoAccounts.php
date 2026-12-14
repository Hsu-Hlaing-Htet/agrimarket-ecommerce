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
        if (! app()->environment('local') || config('mail.default') !== 'log' || ! filter_var(env('AGRIMARKET_SEED_DEMO_USERS', false), FILTER_VALIDATE_BOOL)) {
            throw new RuntimeException('Demo seeding requires APP_ENV=local, MAIL_MAILER=log, and AGRIMARKET_SEED_DEMO_USERS=true.');
        }
    }

    public static function password(): string
    {
        self::guard();
        return self::$passwordHash ??= Hash::make('p@ssword');
    }

    public static function email(string $role, int $number): string
    {
        $roleOffset = [User::ROLE_ADMIN => 0, User::ROLE_CUSTOMER => 1000, User::ROLE_FARMER => 2000, User::ROLE_DELIVERY_AGENT => 3000][$role];
        $serial = $roleOffset + $number;
        $given = ['aung', 'su', 'thiri', 'kyaw', 'may', 'htet', 'nandar', 'min', 'wai', 'phyo', 'zin', 'thant'];
        $family = ['aung', 'myatnoe', 'htun', 'win', 'kyaw', 'thandar', 'naing', 'oo', 'mon', 'lin', 'soe', 'phyo'];
        $name = $given[($serial - 1) % count($given)].$family[intdiv($serial - 1, count($given)) % count($family)];

        return $name.$serial.'@gmail.com';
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
