<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demo seeders are restricted to the local environment.');
        }

        DemoAccounts::guard();

        $this->call([
            AdminSeeder::class,
            CategorySeeder::class,
            CustomerSeeder::class,
            CustomerFeedbackSeeder::class,
            FarmerSeeder::class,
            DeliveryAgentSeeder::class,
            ProductSeeder::class,
            OrderWorkflowSeeder::class,
        ]);
    }
}
