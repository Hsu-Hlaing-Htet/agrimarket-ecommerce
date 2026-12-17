<?php

namespace Database\Factories;

use App\Models\FarmerProfile;
use App\Models\User;
use App\Support\FarmerRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Arr;

class FarmerProfileFactory extends Factory
{
    protected $model = FarmerProfile::class;

    public function definition(): array
    {
        $locations = FarmerRegistration::locations();
        $region = Arr::random(array_keys($locations));
        $township = Arr::random(array_keys($locations[$region]['townships']));

        $crop = Arr::random([
            ['Crop farm', ['Rice', 'Pulses and beans']],
            ['Orchard', ['Fruit']],
            ['Mixed crop farm', ['Maize', 'Vegetables']],
            ['Crop farm', ['Oilseeds', 'Pulses and beans']],
            ['Other', ['Vegetables', 'Other crops']],
        ]);
        $villageWard = 'Ward '.random_int(1, 12);

        return [
            'user_id' => User::factory()->farmer(),
            'farm_name' => Arr::random(['Shwe Thazin', 'Mya Yadanar', 'Aye Chan', 'Thiri Mingalar', 'Hnin Si', 'Aung Myay']).' Farm',
            'state_region' => $region,
            'township' => $township,
            'farm_address' => 'Plot '.random_int(1, 300).', '.$villageWard.', '.$locations[$region]['townships'][$township].', '.$locations[$region]['name'],
            'farm_size_acres' => number_format(random_int(50, 4500) / 100, 2, '.', ''),
            'farm_type' => $crop[0],
            'main_products' => $crop[1],
            'village_ward' => $villageWard,
            'ownership_type' => Arr::random(['Owned', 'Rented', 'Other']),
            'description' => 'Family-run farm growing '.implode(' and ', array_map('strtolower', $crop[1])).' for local markets.',
        ];
    }
}
