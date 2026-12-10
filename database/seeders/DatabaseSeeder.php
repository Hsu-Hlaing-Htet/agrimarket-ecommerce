<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $this->call(CategorySeeder::class);

        if (filter_var(config('agrimarket.seed_demo_users'), FILTER_VALIDATE_BOOL)) {
            $this->call([
                AdminSeeder::class,
                CustomerSeeder::class,
                FarmerSeeder::class,
                DeliveryAgentSeeder::class,
            ]);
        }
    }
}
