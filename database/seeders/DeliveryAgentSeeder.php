<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DeliveryAgentSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::guard();
        DemoAccounts::password();
        User::withoutEvents(function (): void {
            foreach (range(1, 15) as $number) {
                DemoAccounts::create(User::ROLE_DELIVERY_AGENT, $number);
            }
        });
    }
}
