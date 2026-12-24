<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Arr;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => Arr::random(['Aung', 'Thiri', 'Htet', 'Nandar', 'Wai', 'Min']),
            'last_name' => Arr::random(['Kyaw Thu', 'Hlaing Win', 'Phyo Aung', 'May Zin', 'Thet Naing']),
            'email' => 'synthetic.'.Str::uuid().'@gmail.com',
            'phone' => '+959'.random_int(770000000, 779999999),
            'address' => 'No. '.random_int(1, 300).', '.Arr::random(['Thazin', 'Padauk', 'Mingalar', 'Shwe Taung']).' Demo Street, Yangon',
            'township' => 'Kamayut',
            'state_region' => 'MMR013',
            'role' => User::ROLE_CUSTOMER,
            'account_status' => User::STATUS_ACTIVE,
            'selling_enabled' => null,
            'is_online' => null,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('p@ssword'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Stable identities for the reserved local demo cohort.
     */
    public function demo(string $role, int $number): static
    {
        $serial = \Database\Seeders\DemoAccounts::serial($role, $number);
        $townships = ['Kamayut', 'Hlaing', 'Insein', 'Mingaladon', 'Thanlyin', 'Hmawbi', 'Hlegu'];
        $township = $townships[$number % count($townships)];
        [$first, $last] = \Database\Seeders\DemoAccounts::names($number);
        $nrc = \App\Support\MyanmarNrc::canonicalize('12/'.\App\Support\MyanmarNrc::referenceData()['townships']['12'][0]['code'].'(N)'.sprintf('%06d', 800000 + $serial));

        return $this->state(fn () => [
            'first_name' => $first,
            'last_name' => $last,
            'email' => \Database\Seeders\DemoAccounts::email($role, $number),
            'phone' => '+95977'.sprintf('%07d', $serial),
            'gender' => $number % 20 === 0 ? 'OTHER' : ($number % 2 === 0 ? 'MALE' : 'FEMALE'),
            'date_of_birth' => sprintf('%04d-%02d-%02d', 1965 + $number % 35, 1 + $number % 12, 1 + $number % 28),
            'nrc' => $nrc,
            'nrc_fingerprint' => \App\Support\MyanmarNrc::fingerprint($nrc),
            'address' => \Database\Seeders\DemoAccounts::address($number),
            'township' => $township,
            'state_region' => in_array($role, [User::ROLE_CUSTOMER, User::ROLE_FARMER], true) ? 'MMR013' : null,
            'role' => $role,
            'account_status' => User::STATUS_ACTIVE,
            'selling_enabled' => null,
            'is_online' => null,
            'email_verified_at' => now()->subDays(499 + $number),
            'created_at' => now()->subDays(500 + $number),
            'updated_at' => now()->subDays(499 + $number),
            'remember_token' => null,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function farmer(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_FARMER,
            'selling_enabled' => false,
            'is_online' => null,
        ]);
    }

    public function bannedFarmer(): static
    {
        return $this->farmer()->state(fn () => ['account_status' => User::STATUS_BANNED]);
    }

    public function deliveryAgent(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_DELIVERY_AGENT,
            'address' => null,
            'township' => null,
            'selling_enabled' => null,
            'is_online' => false,
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => User::ROLE_ADMIN,
            'address' => null,
            'township' => null,
            'selling_enabled' => null,
            'is_online' => null,
        ]);
    }
}
