<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DemoAccounts::withoutOutgoingMail(fn () => $this->call([
            AdminSeeder::class,
            CategorySeeder::class,
            CustomerSeeder::class,
            CustomerFeedbackSeeder::class,
            ContactInquirySeeder::class,
            FarmerSeeder::class,
            DeliveryAgentSeeder::class,
            ProductSeeder::class,
            OrderWorkflowSeeder::class,
            ProductReviewSeeder::class,
        ]));
    }
}
