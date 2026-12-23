<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::withoutOutgoingMail(function (): void {
            User::withoutEvents(function (): void {
                foreach (range(1, 250) as $number) {
                    DemoAccounts::create(User::ROLE_CUSTOMER, $number, [
                        'account_status' => $number % 10 === 0 ? User::STATUS_BANNED : User::STATUS_ACTIVE,
                        'email_verified_at' => $number % 11 === 0 ? null : now()->subDays(499 + $number),
                    ]);
                }
            });
        });
    }
}
