<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo account seeders are restricted to the local environment.');
        }

        if (config('mail.default') !== 'log') {
            throw new RuntimeException('Local demo account seeding requires MAIL_MAILER=log.');
        }

        $email = 'admin@agrimarket.com';
        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            if ($existing->role !== User::ROLE_ADMIN) {
                throw new RuntimeException('The Admin demo email is already used by another account.');
            }

            return;
        }

        $user = new User();
        $user->forceFill([
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => $email,
            'phone' => '+959000000001',
            'address' => null,
            'township' => null,
            'password' => Hash::make('p@ssword'),
            'role' => User::ROLE_ADMIN,
            'account_status' => User::STATUS_ACTIVE,
            'selling_enabled' => null,
            'is_online' => null,
            'email_verified_at' => now(),
        ]);
        $user->save();
    }
}
