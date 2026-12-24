<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\MyanmarNrc;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use RuntimeException;

final class DemoAccounts
{
    private const PRIMARY_ADMIN_EMAIL = 'admin@agrimarket.com';
    private static ?string $passwordHash = null;
    private static ?array $emails = null;
    private const NAMES = ['Aung', 'Thant', 'Htet', 'Kyaw', 'Nyein', 'Su', 'Thiri', 'May', 'Wai', 'Min', 'Hla', 'Zin', 'Nandar', 'Phyo', 'Thet'];
    private const COUNTS = [User::ROLE_CUSTOMER => 250, User::ROLE_FARMER => 65, User::ROLE_DELIVERY_AGENT => 15];

    public static function guard(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo seeding requires APP_ENV=local.');
        }
    }

    public static function withoutOutgoingMail(callable $seed): mixed
    {
        self::guard();
        $originalMail = config('mail');
        $safeMailers = [];
        foreach (array_keys($originalMail['mailers'] ?? []) as $name) {
            $safeMailers[$name] = ['transport' => 'log'];
        }
        $safeMailers['log'] = ['transport' => 'log'];

        try {
            config()->set('mail', array_replace($originalMail, [
                'default' => 'log',
                'driver' => 'log',
                'mailers' => $safeMailers,
            ]));
            Mail::forgetMailers();
            // Queued notifications must not outlive this temporary mail setting.
            return Queue::fakeFor($seed);
        } finally {
            config()->set('mail', $originalMail);
            Mail::forgetMailers();
        }
    }

    public static function password(): string
    {
        self::guard();
        return self::$passwordHash ??= Hash::make('p@ssword');
    }

    public static function serial(string $role, int $number): int
    {
        return match ($role) {
            User::ROLE_ADMIN => $number,
            User::ROLE_CUSTOMER => 1000 + $number,
            User::ROLE_FARMER => 2000 + $number,
            User::ROLE_DELIVERY_AGENT => 3000 + $number,
        };
    }

    public static function email(string $role, int $number): string
    {
        if ($role === User::ROLE_ADMIN && $number === 1) {
            return self::PRIMARY_ADMIN_EMAIL;
        }
        if ($role !== User::ROLE_ADMIN) {
            self::$emails ??= self::buildEmails();
            return self::$emails[$role.':'.$number] ?? throw new RuntimeException('Unknown demo account number.');
        }
        $serial = self::serial($role, $number);
        $given = ['aung', 'su', 'thiri', 'kyaw', 'may', 'htet', 'nandar', 'min', 'wai', 'phyo', 'zin', 'thant'];
        $family = ['aung', 'myatnoe', 'htun', 'win', 'kyaw', 'thandar', 'naing', 'oo', 'mon', 'lin', 'soe', 'phyo'];
        $name = $given[($serial - 1) % count($given)].$family[intdiv($serial - 1, count($given)) % count($family)];

        return $name.$serial.'@gmail.com';
    }

    public static function names(int $number): array
    {
        $count = count(self::NAMES);
        return [self::NAMES[$number % $count], self::NAMES[intdiv($number, $count) % $count].' '.self::NAMES[($number + 4) % $count]];
    }

    public static function address(int $number): string
    {
        $townships = ['Kamayut', 'Hlaing', 'Insein', 'Mingaladon', 'Thanlyin', 'Hmawbi', 'Hlegu'];
        return 'No. '.(10 + $number).', Thazin Street, Ward '.(1 + $number % 12).', '.$townships[$number % count($townships)].', Yangon';
    }

    public static function find(string $role, int $number): ?User
    {
        $serial = self::serial($role, $number);
        $nrc = MyanmarNrc::canonicalize('12/'.MyanmarNrc::referenceData()['townships']['12'][0]['code'].'(N)'.sprintf('%06d', 800000 + $serial));
        [$first, $last] = self::names($number);
        return User::where('role', $role)->where('phone', '+95977'.sprintf('%07d', $serial))
            ->where('nrc_fingerprint', MyanmarNrc::fingerprint($nrc))
            ->where('first_name', $first)->where('last_name', $last)->first();
    }

    private static function buildEmails(): array
    {
        $emails = $counts = [];
        foreach (self::COUNTS as $role => $limit) {
            foreach (range(1, $limit) as $number) {
                $base = strtolower(str_replace(' ', '', implode('', self::names($number))));
                $counts[$base] = ($counts[$base] ?? 0) + 1;
                $emails[$role.':'.$number] = $base.($counts[$base] > 1 ? $counts[$base] : '').'@gmail.com';
            }
        }
        return $emails;
    }

    public static function create(string $role, int $number, array $overrides = []): User
    {
        self::guard();
        $email = self::email($role, $number);
        $existing = self::find($role, $number);
        if ($existing) {
            if ($role !== User::ROLE_ADMIN) {
                if (User::where('email', $email)->where('id', '!=', $existing->id)->exists()) {
                    throw new RuntimeException('A demo email is already in use. No account was overwritten.');
                }
                $address = self::address($number);
                $changes = [];
                if ($existing->email !== $email) $changes['email'] = $email;
                if ($existing->address === $address.' (synthetic demo)') $changes['address'] = $address;
                if ($existing->state_region === null
                    && in_array($existing->township, ['Kamayut', 'Hlaing', 'Insein', 'Mingaladon', 'Thanlyin', 'Hmawbi', 'Hlegu'], true)
                    && in_array($existing->address, [$address, $address.' (synthetic demo)'], true)) {
                    $changes['state_region'] = 'MMR013';
                }
                if ($changes) {
                    DB::table('users')->where('id', $existing->id)->update($changes);
                    $existing->forceFill($changes);
                }
            }
            return $existing;
        }

        if (User::where('email', $email)->exists()) {
            throw new RuntimeException('A demo email is already in use. No account was overwritten.');
        }
        if (User::where('phone', '+95977'.sprintf('%07d', self::serial($role, $number)))->exists()) {
            throw new RuntimeException('A reserved demo phone belongs to another account. No account was created.');
        }

        return User::factory()->demo($role, $number)->create(array_merge($overrides, [
            'password' => self::password(),
        ]));
    }
}
