<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CategorySeeder extends Seeder
{
    private const DESCRIPTIONS = [
        'Vegetables' => 'Fresh leafy greens, roots, gourds and other vegetables grown by local farmers.',
        'Fruits' => 'Seasonal Myanmar fruits harvested from local orchards and farms.',
        'Grains' => 'Rice, maize, millet and other grains grown for everyday meals.',
        'Beans & Pulses' => 'Locally grown beans, peas and pulses for cooking and storage.',
        'Spices' => 'Fresh and dried herbs, chillies and aromatic spices from local growers.',
        'Oilseed Crops' => 'Sesame, groundnuts, sunflower seeds and other locally grown oilseeds.',
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Development categories are restricted to the local environment.');
        }

        DemoAccounts::guard();

        DB::transaction(function (): void {
            foreach (self::DESCRIPTIONS as $name => $description) {
                $category = Category::query()->where('name', $name)->lockForUpdate()->first();
                if (! $category) {
                    $category = new Category(['name' => $name, 'description' => $description, 'status' => Category::STATUS_ACTIVE]);
                    $category->created_at = now()->subDays(540);
                    $category->updated_at = $category->created_at;
                    $category->save();
                } elseif (blank($category->description)) {
                    // Preserve any description or status that an administrator has edited.
                    $category->update(['description' => $description]);
                }
            }

            $bean = Category::query()->where('name', 'Bean')->lockForUpdate()->first();
            if ($bean) {
                $referenced = DB::table('products')->where('category_id', $bean->id)->exists();
                if ($referenced) {
                    throw new RuntimeException('Bean has product references. Owner approval is required before merging or deleting it.');
                }
                if (trim((string) $bean->description) !== 'beans') {
                    throw new RuntimeException('Bean is not the verified redundant demo category. It was preserved.');
                }
                $bean->delete();
            }

            $oldName = 'Demo - Seasonal Seedlings';
            $newName = 'Seasonal Vegetables';
            $description = 'Seasonal vegetable crops that are currently unavailable for listing.';
            $legacy = Category::query()->where('name', $oldName)->lockForUpdate()->first();
            $current = Category::query()->where('name', $newName)->lockForUpdate()->first();
            if ($legacy) {
                if ($current || $legacy->status !== Category::STATUS_INACTIVE
                    || $legacy->description !== 'Seasonal category temporarily unavailable (synthetic demo).'
                    || DB::table('products')->where('category_id', $legacy->id)->exists()) {
                    throw new RuntimeException('The legacy demo category has changed or is referenced. It was preserved for review.');
                }
                $legacy->update(['name' => $newName, 'description' => $description]);
            } elseif (! $current) {
                $current = new Category(['name' => $newName, 'description' => $description, 'status' => Category::STATUS_INACTIVE]);
                $current->created_at = now()->subDays(540);
                $current->updated_at = $current->created_at;
                $current->save();
            } elseif ($current->status !== Category::STATUS_INACTIVE || $current->description !== $description) {
                throw new RuntimeException('Seasonal Vegetables already exists with different data. It was preserved.');
            }
        });
    }
}
