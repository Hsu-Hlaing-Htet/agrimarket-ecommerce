<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use RuntimeException;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Development categories are restricted to the local environment.');
        }

        DemoAccounts::guard();

        foreach ([
            'Vegetables',
            'Fruits',
            'Grains',
            'Beans & Pulses',
            'Spices',
            'Oilseed Crops',
        ] as $name) {
            Category::query()->firstOrCreate(
                ['name' => $name],
                ['status' => Category::STATUS_ACTIVE],
            );
        }

        Category::query()->firstOrCreate(
            ['name' => 'Demo - Seasonal Seedlings'],
            ['description' => 'Seasonal category temporarily unavailable (synthetic demo).', 'status' => Category::STATUS_INACTIVE],
        );
    }
}
