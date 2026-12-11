<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo account seeders are restricted to the local environment.');
        }

        if (config('mail.default') !== 'log') {
            throw new RuntimeException('Local demo account seeding requires MAIL_MAILER=log.');
        }

        $this->seedDemoCustomer();
        $this->seedSampleCustomers();
    }

    private function seedDemoCustomer(): void
    {
        $email = 'mgmg@gmail.com';
        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            if ($existing->role !== User::ROLE_CUSTOMER) {
                throw new RuntimeException('The Customer demo email is already used by another account.');
            }

            return;
        }

        $user = new User();
        $user->forceFill([
            'first_name' => 'Mg',
            'last_name' => 'Mg',
            'email' => $email,
            'phone' => '+959000000002',
            'address' => 'No. 10, Demo Street, Kamayut Township, Yangon',
            'township' => 'Kamayut',
            'password' => Hash::make('p@ssword'),
            'role' => User::ROLE_CUSTOMER,
            'account_status' => User::STATUS_ACTIVE,
            'selling_enabled' => null,
            'is_online' => null,
            'email_verified_at' => now(),
        ]);
        $user->save();
    }

    private function seedSampleCustomers(): void
    {
        foreach (range(1, 3) as $number) {
            $email = sprintf('sample.customer.%02d@example.test', $number);
            $existing = User::query()->where('email', $email)->first();

            if ($existing) {
                if ($existing->role !== User::ROLE_CUSTOMER) {
                    throw new RuntimeException('A sample customer email is already used by another account.');
                }

                continue;
            }

            $sample = User::factory()->make([
                'email' => $email,
                'password' => Hash::make('p@ssword'),
            ]);
            $sample->forceFill([
                'role' => User::ROLE_CUSTOMER,
                'account_status' => User::STATUS_ACTIVE,
                'selling_enabled' => null,
                'is_online' => null,
                'email_verified_at' => now(),
            ])->save();
        }
    }
}
