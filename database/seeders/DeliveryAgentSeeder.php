<?php

namespace Database\Seeders;

use App\Models\User;

class DeliveryAgentSeeder extends DevelopmentAccountSeeder
{
    protected function accountType(): string
    {
        return 'delivery_agent';
    }

    protected function role(): string
    {
        return User::ROLE_DELIVERY_AGENT;
    }
}
