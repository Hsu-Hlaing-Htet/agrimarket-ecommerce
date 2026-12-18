<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::guard();
        User::withoutEvents(function (): void {
            DemoAccounts::create(User::ROLE_ADMIN, 1);
        });
    }
}
