<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DeliveryAgentSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::withoutOutgoingMail(function (): void {
            User::withoutEvents(function (): void {
                foreach (range(1, 15) as $number) {
                    DemoAccounts::create(User::ROLE_DELIVERY_AGENT, $number, [
                        'account_status' => $number % 10 === 0 ? User::STATUS_SUSPENDED : User::STATUS_ACTIVE,
                        'is_online' => $number % 3 === 0,
                        'email_verified_at' => $number % 11 === 0 ? null : now()->subDays(180 + $number),
                    ]);
                }
            });
        });
    }
}
