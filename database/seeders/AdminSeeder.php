<?php

namespace Database\Seeders;

use App\Models\User;

class AdminSeeder extends DevelopmentAccountSeeder
{
    protected function accountType(): string
    {
        return 'admin';
    }

    protected function role(): string
    {
        return User::ROLE_ADMIN;
    }
}
