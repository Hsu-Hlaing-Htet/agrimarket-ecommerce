<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DeliveryAgentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo account seeders are restricted to the local environment.');
        }

        if (config('mail.default') !== 'log') {
            throw new RuntimeException('Local demo account seeding requires MAIL_MAILER=log.');
        }

        $email = 'aungaung@gmail.com';
        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            if ($existing->role !== User::ROLE_DELIVERY_AGENT) {
                throw new RuntimeException('The Delivery Agent demo email is already used by another account.');
            }

            return;
        }

        $user = new User();
        $user->forceFill([
            'first_name' => 'Aung',
            'last_name' => 'Aung',
            'email' => $email,
            'phone' => '+959000000004',
            'address' => null,
            'township' => null,
            'password' => Hash::make('p@ssword'),
            'role' => User::ROLE_DELIVERY_AGENT,
            'account_status' => User::STATUS_ACTIVE,
            'selling_enabled' => null,
            'is_online' => false,
            'email_verified_at' => now(),
        ]);
        $user->save();
    }
}
