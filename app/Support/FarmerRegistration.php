<?php

namespace App\Support;

use Illuminate\Validation\Rule;

final class FarmerRegistration
{
    public const TYPES = ['Crop farm', 'Orchard', 'Mixed crop farm', 'Other'];
    public const PRODUCTS = ['Rice', 'Maize', 'Pulses and beans', 'Oilseeds', 'Vegetables', 'Fruit', 'Tea', 'Coffee', 'Spices', 'Other crops'];
    public const FIELDS = ['farm_name', 'state_region', 'township', 'farm_address', 'farm_size_acres', 'farm_type', 'main_products', 'village_ward', 'ownership_type', 'description'];

    public static function locations(): array
    {
        return json_decode(file_get_contents(resource_path('data/myanmar-farm-locations.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    public static function rules(mixed $region = null, ?int $farmerId = null): array
    {
        $locations = self::locations();
        return [
            'farm' => ['required', 'array:'.implode(',', self::FIELDS)],
            'farm.farm_name' => ['required', 'string', 'max:160'],
            'farm.state_region' => ['nullable', Rule::in(array_keys($locations))],
            'farm.township' => ['nullable', Rule::in(array_keys($locations[is_string($region) ? $region : '']['townships'] ?? []))],
            'farm.farm_address' => ['nullable', 'string', 'max:2000'],
            'farm.farm_size_acres' => ['required', 'numeric', 'decimal:0,4', 'min:0.0001', 'max:99999999.9999'],
            'farm.farm_type' => ['required', Rule::in(self::TYPES)],
            'farm.main_products' => ['required', 'array', 'min:1', 'max:10'],
            'farm.main_products.*' => ['required', 'string', 'distinct', Rule::in(self::PRODUCTS)],
            'farm.village_ward' => ['nullable', 'string', 'max:160'],
            'farm.ownership_type' => ['nullable', Rule::in(['Owned', 'Rented', 'Other'])],
            'farm.description' => ['nullable', 'string', 'max:5000'],
            'nrc_number' => ['required', 'string', function ($attribute, $value, $fail) {
                if (! MyanmarNrc::canonicalize($value)) $fail('Enter a valid complete NRC number.');
            }, function ($attribute, $value, $fail) use ($farmerId) {
                $canonical = MyanmarNrc::canonicalize($value);
                if ($canonical && MyanmarNrc::isAssignedToAnotherUser($canonical, $farmerId)) {
                    $fail('This NRC number is already assigned to an account.');
                }
            }],
            'nrc_document' => ['required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:5120'],
            'farm_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }
}
