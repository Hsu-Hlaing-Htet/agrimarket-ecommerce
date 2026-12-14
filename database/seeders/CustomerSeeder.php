<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::guard();
        DemoAccounts::password();
        User::withoutEvents(function (): void {
            foreach (range(1, 250) as $number) {
                DemoAccounts::create(User::ROLE_CUSTOMER, $number);
            }
        });
    }
}
