<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductSeeder extends Seeder
{
    private const CATALOGUE = [
        'Vegetables' => [
            ['Taunggyi Shan Potatoes', 'Firm, earthy potatoes grown in cool southern Shan fields.', 1800, 12, 90, 'potato'],
            ['Mandalay Roselle Leaves', 'Fresh tart roselle leaves, sorted for traditional soups.', 2400, 8, 70, 'roselle'],
            ['Pyin Oo Lwin Carrots', 'Sweet, crisp carrots harvested from highland farms.', 2200, 10, 100, 'carrot'],
            ['Inle Lake Tomatoes', 'Sun-ripened tomatoes from the Inle basin, packed fresh.', 2600, 6, 80, 'tomato'],
            ['Bago Water Spinach', 'Tender morning-picked water spinach for quick stir-fries.', 1400, 7, 75, 'water-spinach'],
            ['Ayeyarwady okra', 'Young green okra selected for a tender texture.', 1900, 9, 65, 'okra'],
            ['Yangon cauliflower', 'Compact white cauliflower heads from peri-urban growers.', 2800, 8, 95, 'cauliflower'],
            ['Meiktila onions', 'Aromatic dry onions suitable for everyday cooking.', 3200, 11, 120, 'onion'],
            ['Mon State cucumber', 'Cool, crunchy cucumbers picked at market size.', 1600, 5, 60, 'cucumber'],
            ['Shan long beans', 'Fresh long beans with a crisp bite and mild flavour.', 2100, 6, 70, 'long-bean'],
            ['Nay Pyi Taw pumpkin', 'Sweet orange pumpkin with firm flesh for curries.', 1700, 15, 110, 'pumpkin'],
            ['Kachin mustard greens', 'Peppery mustard greens, freshly bundled from local plots.', 2000, 4, 55, 'mustard-greens'],
            ['Magway eggplant', 'Glossy purple eggplants with soft, creamy flesh.', 2300, 7, 85, 'eggplant'],
            ['Tanintharyi bitter gourd', 'Fresh bitter gourd selected for balanced size and firmness.', 2500, 5, 55, 'bitter-gourd'],
            ['Sagaing green chilli', 'Bright green chillies with a lively, medium heat.', 5200, 3, 45, 'green-chilli'],
        ],
        'Fruits' => [
            ['Mandalay Sein Ta Lone mango', 'Fragrant, golden Sein Ta Lone mangoes from central Myanmar.', 6500, 8, 100, 'mango'],
            ['Shan avocado', 'Creamy avocados grown in the cool southern Shan highlands.', 4800, 6, 80, 'avocado'],
            ['Pyin Oo Lwin strawberries', 'Sweet-tart highland strawberries handled with care.', 12000, 4, 50, 'strawberry'],
            ['Mon State rambutan', 'Juicy red rambutan harvested at peak ripeness.', 5500, 8, 90, 'rambutan'],
            ['Ayeyarwady pomelo', 'Large, fragrant pomelo with gently sweet citrus segments.', 3800, 10, 100, 'pomelo'],
            ['Shan oranges', 'Bright citrus oranges with a refreshing balance of sweet and tart.', 4200, 7, 80, 'orange'],
            ['Bago papaya', 'Ripe, soft papaya with a mellow tropical sweetness.', 2300, 5, 70, 'papaya'],
            ['Tanintharyi pineapple', 'Aromatic pineapple with golden flesh and lively sweetness.', 2500, 9, 100, 'pineapple'],
            ['Mawlamyine durian', 'Rich, fragrant durian from established Mon State orchards.', 15000, 5, 45, 'durian'],
            ['Kachin passion fruit', 'Tangy passion fruit with a bright, aromatic pulp.', 7000, 4, 50, 'passion-fruit'],
            ['Yangon guava', 'Crisp green guava with a clean, lightly sweet flavour.', 2800, 8, 95, 'guava'],
            ['Shan plums', 'Juicy highland plums with a pleasantly tart finish.', 5200, 6, 65, 'plum'],
            ['Mon State jackfruit', 'Golden jackfruit bulbs with a sweet tropical aroma.', 4500, 10, 85, 'jackfruit'],
            ['Magway watermelon', 'Refreshing red-flesh watermelon harvested fully ripe.', 1300, 12, 120, 'watermelon'],
            ['Mandalay banana', 'Naturally sweet local bananas, ripened on the plant.', 1800, 7, 100, 'banana'],
            ['Nay Pyi Taw lime', 'Fresh fragrant limes for cooking, drinks and preserves.', 2600, 3, 40, 'lime'],
            ['Shan persimmon', 'Firm orange persimmons from cool highland orchards.', 6500, 5, 60, 'persimmon'],
        ],
        'Grains' => [
            ['Ayeyarwady Paw San rice', 'Aromatic Paw San rice milled from delta paddy.', 3200, 60, 400, 'rice'],
            ['Shan sticky rice', 'Locally grown glutinous rice for traditional meals.', 2800, 50, 350, 'rice'],
            ['Sagaing brown rice', 'Whole-grain brown rice with a nutty, hearty texture.', 3000, 45, 320, 'rice'],
            ['Bago broken rice', 'Clean broken rice suitable for porridge and daily cooking.', 1900, 55, 380, 'rice'],
            ['Magway sesame rice', 'Fragrant local rice cleaned and packed by the farm.', 2900, 42, 310, 'rice'],
            ['Mandalay maize grain', 'Dried maize kernels graded for household and feed use.', 1700, 70, 500, 'maize'],
            ['Shan red rice', 'Distinctive red rice grown in upland fields.', 3600, 35, 240, 'rice'],
            ['Ayeyarwady glutinous rice', 'Soft-cooking glutinous rice from delta growers.', 2750, 60, 420, 'rice'],
            ['Nay Pyi Taw sorghum', 'Drought-tolerant sorghum grain, cleaned and dried.', 2100, 65, 450, 'sorghum'],
            ['Monywa millet', 'Small golden millet grains for porridge and flour.', 2500, 30, 220, 'millet'],
            ['Shan black rice', 'Deep-coloured whole rice with a rich, chewy texture.', 4800, 28, 190, 'rice'],
            ['Pathein fragrant rice', 'Long-grain delta rice with a light natural aroma.', 3400, 75, 520, 'rice'],
            ['Meiktila wheat grain', 'Clean wheat kernels from central dry-zone farms.', 2300, 48, 300, 'wheat'],
            ['Kachin upland rice', 'Locally cultivated upland rice with a firm grain.', 3300, 32, 220, 'rice'],
            ['Mandalay white maize', 'Sun-dried white maize kernels from local fields.', 1800, 80, 540, 'maize'],
            ['Bago parboiled rice', 'Parboiled rice that cooks into separate, hearty grains.', 3000, 70, 500, 'rice'],
            ['Magway pearl millet', 'Clean pearl millet grown in Myanmar’s dry zone.', 2400, 35, 260, 'millet'],
        ],
        'Beans & Pulses' => [
            ['Sagaing green gram', 'Clean green gram from central Myanmar farms.', 3900, 45, 330, 'green-gram'],
            ['Magway chickpeas', 'Firm chickpeas sorted and dried for curries or snacks.', 4200, 40, 300, 'chickpea'],
            ['Mandalay pigeon peas', 'Locally grown pigeon peas with a mild, earthy flavour.', 3500, 42, 310, 'pigeon-pea'],
            ['Bago black gram', 'Clean black gram suitable for soups and traditional dishes.', 3700, 50, 360, 'black-gram'],
            ['Ayeyarwady butter beans', 'Creamy butter beans grown in delta fields.', 4400, 28, 210, 'butter-bean'],
            ['Sagaing red kidney beans', 'Rich red beans sorted for even cooking.', 4600, 32, 230, 'kidney-bean'],
            ['Shan soybean', 'Locally grown soybeans, cleaned and ready for cooking.', 3100, 55, 400, 'soybean'],
            ['Magway cowpeas', 'Drought-season cowpeas with a soft, creamy centre.', 3300, 47, 330, 'cowpea'],
            ['Monywa yellow peas', 'Mild yellow peas for soups, snacks and flour.', 3000, 38, 280, 'yellow-pea'],
            ['Bago mung dal', 'Split mung beans cleaned and packed by local growers.', 4100, 34, 240, 'mung-dal'],
            ['Mandalay white chickpeas', 'Naturally dried white chickpeas with a tender cook.', 4300, 27, 200, 'chickpea'],
            ['Shan rice beans', 'Small red rice beans from upland mixed farms.', 3900, 25, 180, 'rice-bean'],
            ['Ayeyarwady black-eyed peas', 'Mild black-eyed peas harvested from delta fields.', 3200, 40, 290, 'black-eyed-pea'],
            ['Sagaing lentils', 'Clean local lentils for everyday soups and curries.', 4800, 22, 160, 'lentil'],
            ['Meiktila horse gram', 'Robust horse gram adapted to dry-zone cultivation.', 2900, 36, 250, 'horse-gram'],
            ['Bago lima beans', 'Freshly dried lima beans with a buttery texture.', 4500, 25, 180, 'lima-bean'],
            ['Magway moth beans', 'Small drought-season moth beans, carefully cleaned.', 3400, 30, 210, 'moth-bean'],
        ],
        'Spices' => [
            ['Shan turmeric', 'Sun-dried turmeric fingers with a warm, earthy aroma.', 7500, 18, 120, 'turmeric'],
            ['Mandalay ginger', 'Fresh ginger roots with a bright, warming flavour.', 4800, 15, 100, 'ginger'],
            ['Sagaing dried chilli', 'Carefully dried red chillies with a bold, smoky heat.', 9200, 14, 90, 'dried-chilli'],
            ['Magway coriander seed', 'Clean coriander seeds with a sweet citrus fragrance.', 5600, 22, 150, 'coriander'],
            ['Shan garlic', 'Aromatic whole garlic bulbs from cool highland farms.', 7000, 20, 140, 'garlic'],
            ['Mandalay lemongrass', 'Fresh lemon-scented stalks for broths and curries.', 2500, 8, 70, 'lemongrass'],
            ['Bago black pepper', 'Sun-dried peppercorns with a warm, sharp flavour.', 11000, 12, 80, 'black-pepper'],
            ['Rakhine bird eye chilli', 'Small, fiery bird eye chillies harvested by hand.', 12500, 6, 55, 'bird-eye-chilli'],
            ['Mon galangal', 'Fragrant galangal roots for traditional soups.', 3900, 10, 80, 'galangal'],
            ['Shan cumin seed', 'Earthy cumin seeds cleaned and dried at the farm.', 6800, 12, 90, 'cumin'],
            ['Ayeyarwady shallots', 'Sweet, aromatic shallots from delta fields.', 3900, 25, 180, 'shallot'],
            ['Taunggyi celery leaves', 'Fresh aromatic celery leaves picked in the highlands.', 3200, 4, 45, 'celery'],
            ['Magway dried turmeric', 'Clean dried turmeric slices from dry-zone farms.', 8200, 15, 100, 'turmeric'],
            ['Monywa ginger', 'Firm ginger roots with a lively, fresh aroma.', 4600, 12, 85, 'ginger'],
            ['Mandalay mustard seed', 'Locally grown mustard seed with a gentle pungency.', 5200, 18, 130, 'mustard-seed'],
            ['Shan dried chilli flakes', 'Crushed sun-dried chillies packed for easy cooking.', 9800, 10, 70, 'dried-chilli'],
            ['Tanintharyi cardamom', 'Fragrant cardamom pods from southern forest-edge farms.', 14500, 7, 50, 'cardamom'],
        ],
        'Oilseed Crops' => [
            ['Magway groundnut', 'Dry-zone groundnuts cleaned and graded at source.', 4200, 45, 320, 'groundnut'],
            ['Mandalay sesame seed', 'Small-batch sesame seed with a rich nutty aroma.', 5600, 38, 270, 'sesame'],
            ['Sagaing sunflower seed', 'Clean sunflower seed grown in central Myanmar.', 3600, 40, 300, 'sunflower-seed'],
            ['Meiktila black sesame', 'Distinctive black sesame seed, carefully dried and sorted.', 6800, 25, 180, 'black-sesame'],
            ['Magway white sesame', 'Golden white sesame seed from dry-zone farms.', 5900, 33, 250, 'white-sesame'],
            ['Bago mustard seed', 'Oilseed mustard grown in rotation with delta crops.', 3100, 44, 310, 'mustard-seed'],
            ['Shan perilla seed', 'Aromatic perilla seed harvested from upland plots.', 7200, 16, 120, 'perilla-seed'],
            ['Mandalay peanut kernels', 'Shelled groundnut kernels sorted for size and freshness.', 5100, 30, 220, 'peanut-kernel'],
            ['Sagaing linseed', 'Clean flaxseed from small central-region farms.', 6400, 18, 130, 'linseed'],
            ['Magway sesame mix', 'Naturally mixed sesame seed, cleaned and farm packed.', 5700, 28, 210, 'sesame'],
            ['Ayeyarwady sunflower kernels', 'Shelled sunflower kernels with a mild nutty flavour.', 4900, 22, 160, 'sunflower-seed'],
            ['Meiktila groundnut kernels', 'Crisp dry-zone groundnut kernels, carefully graded.', 5000, 32, 240, 'groundnut'],
            ['Shan pumpkin seed', 'Cleaned pumpkin seeds from highland squash crops.', 8300, 14, 100, 'pumpkin-seed'],
            ['Mandalay safflower seed', 'Locally cultivated safflower seed, dried and sorted.', 3400, 20, 150, 'safflower-seed'],
            ['Magway sesame harvest', 'Aromatic sesame seed from seasonal smallholder harvests.', 5800, 30, 230, 'sesame'],
            ['Sagaing groundnut', 'Well-dried groundnuts from central dry-zone growers.', 4100, 50, 360, 'groundnut'],
            ['Bago sunflower seed', 'Fresh season sunflower seed from delta-region farms.', 3700, 35, 250, 'sunflower-seed'],
        ],
    ];

    public function run(): void
    {
        DemoAccounts::guard();
        if (! \Illuminate\Support\Facades\Schema::hasTable('products') || ! \Illuminate\Support\Facades\Schema::hasTable('product_images')) {
            throw new RuntimeException('Run the approved Product and Product Image migrations before ProductSeeder.');
        }
        $categories = Category::query()->whereIn('status', ['ACTIVE'])->get()->keyBy('name');
        $farmers = collect(range(1, 16))->map(fn (int $number) => DemoAccounts::find(User::ROLE_FARMER, $number))
            ->filter(fn (?User $farmer) => $farmer?->canSell())->values();
        if ($farmers->isEmpty()) throw new RuntimeException('Seed eligible active, KYC-approved demo farmers before ProductSeeder.');
        foreach (self::CATALOGUE as $category => $items) {
            if (! $categories->has($category)) throw new RuntimeException('Seed the active '.$category.' category first.');
        }

        $definitions = [];
        foreach (self::CATALOGUE as $category => $items) foreach ($items as $item) $definitions[] = [$category, ...$item];
        if (count($definitions) !== 100) throw new RuntimeException('Product catalogue must contain exactly 100 definitions.');

        foreach ($farmers as $owner) {
            // Stable per-farmer target, independent of the number/order of eligible farmers.
            $target = 10 + ($owner->id % 11);
            $newImagePaths = [];
            try {
                DB::transaction(function () use ($owner, $target, $definitions, &$newImagePaths): void {
                    $farmer = User::whereKey($owner->id)->lockForUpdate()->firstOrFail();
                    if (! $farmer->canSell()) return;
                    $existing = Product::withTrashed()->where('farmer_id', $farmer->id)->get();
                    $existing->each(function (Product $product) use (&$newImagePaths): void {
                        if (preg_match('/-demo-farmer-'.preg_quote((string) $product->farmer_id, '/').'$/', $product->slug)) {
                            $this->seedImages($product, $this->photoTypeForName($product->name), $newImagePaths);
                        }
                    });
                    $names = $existing->pluck('name')->all();
                    // Preserve owner-created and legacy seeded products, including soft-deleted rows.
                    $remaining = max(0, $target - $existing->count());
                    for ($slot = 0; $slot < count($definitions) && $remaining > 0; $slot++) {
                        $index = ($farmer->id * 7 + $slot) % count($definitions);
                        [$categoryName, $name, $description, $price, $stock, $upperStock, $photoType] = $definitions[$index];
                        if (in_array($name, $names, true)) continue;
                        $category = Category::where('name', $categoryName)->lockForUpdate()->first();
                        if (! $category || $category->status !== Category::STATUS_ACTIVE) continue;
                        $stableSlug = Str::slug($name).'-demo-farmer-'.$farmer->id;
                        if (Product::withTrashed()->where('slug', $stableSlug)->exists()) {
                            throw new RuntimeException('A reserved demo product slug is already in use.');
                        }
                        $stockValue = match ($slot % 10) {
                            2 => 0,
                            3 => 8,
                            default => $stock + (($farmer->id + $slot * 17) % max(1, $upperStock - $stock + 1)),
                        };
                        $product = new Product([
                            'slug' => $stableSlug, 'category_id' => $category->id,
                            'name' => $name, 'description' => $description,
                            'price_mmk_per_kg' => (string) $price,
                            'stock_kg' => sprintf('%d.00', $stockValue),
                            'status' => $slot % 5 === 0 ? 'INACTIVE' : 'ACTIVE',
                        ]);
                        $product->farmer_id = $farmer->id;
                        $product->created_at = now()->subDays(430)->startOfDay()->addHours(10);
                        $product->updated_at = $product->created_at;
                        $product->save();
                        $this->seedImages($product, $photoType, $newImagePaths);
                        $names[] = $name;
                        $remaining--;
                    }
                });
            } catch (\Throwable $error) {
                Storage::disk('public')->delete($newImagePaths);
                throw $error;
            }
        }
    }

    private function photoTypeForName(string $name): ?string
    {
        foreach (self::CATALOGUE as $items) {
            foreach ($items as $item) {
                if ($item[0] === $name) return $item[5];
            }
        }
        return null;
    }

    private function seedImages(Product $product, ?string $photoType, array &$newImagePaths): void
    {
        if (! $photoType || $product->slug !== Str::slug($product->name).'-demo-farmer-'.$product->farmer_id) return;

        $folder = 'products/'.$product->id;
        $images = $product->images()->orderBy('position')->get();
        $originalPaths = $images->pluck('path')->all();
        // Farmer replacements use different paths and must never be reseeded.
        if ($images->contains(fn ($image) => ! preg_match('~^'.preg_quote($folder, '~').'/(?:demo-\d{3}-\d+\.jpg|demo-[a-z-]+-[123]\.webp|seed-[a-z-]+-[123]-[a-f0-9]{32}\.(?:jpe?g|png|webp))$~', $image->path))) return;

        $sources = [];
        for ($variation = 1; $variation <= 3; $variation++) {
            $matches = array_values(array_filter(glob(database_path('seeders/assets/products/'.$photoType.'/'.$variation.'.*')) ?: [],
                fn ($path) => is_file($path) && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp'], true)));
            if (count($matches) > 1) throw new RuntimeException('Use only one image extension for '.$photoType.'/'.$variation.'.');
            if ($matches) $sources[$variation] = $matches[0];
        }
        if (! isset($sources[1])) return;

        $disk = Storage::disk('public');
        $paths = [];
        foreach ($sources as $variation => $source) {
            $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($source);
            $expectedMime = match ($extension) {
                'jpg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
            };
            if (filesize($source) > 2 * 1024 * 1024 || $mime !== $expectedMime || getimagesize($source) === false) {
                throw new RuntimeException('Seed photo must be a JPG, PNG or WebP image of at most 2 MB: '.$source);
            }
            $existing = $images->first(fn ($image) => preg_match('~^'.preg_quote($folder.'/seed-'.$photoType.'-'.$variation.'-', '~').'[a-f0-9]{32}\.(?:jpe?g|png|webp)$~', $image->path));
            if ($existing && $disk->exists($existing->path)) {
                $paths[] = $existing->path;
                continue;
            }
            $path = $folder.'/seed-'.$photoType.'-'.$variation.'-'.str_replace('-', '', (string) Str::uuid()).'.'.$extension;
            $stream = fopen($source, 'rb');
            if ($stream === false) throw new RuntimeException('Unable to read seed photo: '.$source);
            $newImagePaths[] = $path;
            try {
                if (! $disk->put($path, $stream)) throw new RuntimeException('Unable to copy seed photo: '.$source);
            } finally {
                fclose($stream);
            }
            $paths[] = $path;
        }

        foreach ($paths as $position => $path) {
            $image = $images->get($position);
            if ($image) {
                if ($image->path !== $path || (int) $image->position !== $position || (bool) $image->is_main !== ($position === 0)) {
                    $image->update(['path' => $path, 'position' => $position, 'is_main' => $position === 0]);
                }
            } else {
                $product->images()->create(['path' => $path, 'position' => $position, 'is_main' => $position === 0]);
            }
        }
        $images->skip(count($paths))->each(fn ($image) => $image->delete());
        $obsoletePaths = array_diff($originalPaths, $paths);
        if ($obsoletePaths) {
            DB::afterCommit(function () use ($obsoletePaths, $disk): void {
                foreach ($obsoletePaths as $path) {
                    try {
                        if (! ProductImage::query()->where('path', $path)->exists()) $disk->delete($path);
                    } catch (\Throwable $error) {
                        report($error);
                    }
                }
            });
        }
    }
}
