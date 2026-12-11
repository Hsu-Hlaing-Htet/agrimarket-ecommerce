<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class FarmerSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo account seeders are restricted to the local environment.');
        }

        if (config('mail.default') !== 'log') {
            throw new RuntimeException('Local demo account seeding requires MAIL_MAILER=log.');
        }

        $email = 'hlahtun@gmail.com';
        $existing = User::query()->where('email', $email)->first();

        if ($existing) {
            if ($existing->role !== User::ROLE_FARMER) {
                throw new RuntimeException('The Farmer demo email is already used by another account.');
            }

            return;
        }

        $user = new User();
        $user->forceFill([
            'first_name' => 'Hla',
            'last_name' => 'Htun',
            'email' => $email,
            'phone' => '+959000000003',
            'address' => 'No. 20, Sample Road, Kamayut Township, Yangon',
            'township' => 'Kamayut',
            'password' => Hash::make('p@ssword'),
            'role' => User::ROLE_FARMER,
            'account_status' => User::STATUS_ACTIVE,
            'selling_enabled' => false,
            'is_online' => null,
            'email_verified_at' => now(),
        ]);
        $user->save();
    }
}
