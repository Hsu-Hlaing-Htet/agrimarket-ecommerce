<?php

namespace Database\Seeders;

use App\Models\User;

class CustomerSeeder extends DevelopmentAccountSeeder
{
    protected function accountType(): string
    {
        return 'customer';
    }

    protected function role(): string
    {
        return User::ROLE_CUSTOMER;
    }
}
