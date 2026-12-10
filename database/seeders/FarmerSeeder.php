<?php

namespace Database\Seeders;

use App\Models\User;

class FarmerSeeder extends DevelopmentAccountSeeder
{
    protected function accountType(): string
    {
        return 'farmer';
    }

    protected function role(): string
    {
        return User::ROLE_FARMER;
    }
}
