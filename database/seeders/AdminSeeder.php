<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::guard();
        DemoAccounts::password();
        User::withoutEvents(function (): void {
            foreach (range(1, 1) as $number) {
                DemoAccounts::create(User::ROLE_ADMIN, $number);
            }
        });
    }
}
