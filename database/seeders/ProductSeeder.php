<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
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
            ['Taunggyi Shan Potatoes', 'Firm, earthy potatoes grown in cool southern Shan fields.', 1800, 12, 90],
            ['Mandalay Roselle Leaves', 'Fresh tart roselle leaves, sorted for traditional soups.', 2400, 8, 70],
            ['Pyin Oo Lwin Carrots', 'Sweet, crisp carrots harvested from highland farms.', 2200, 10, 100],
            ['Inle Lake Tomatoes', 'Sun-ripened tomatoes from the Inle basin, packed fresh.', 2600, 6, 80],
            ['Bago Water Spinach', 'Tender morning-picked water spinach for quick stir-fries.', 1400, 7, 75],
            ['Ayeyarwady okra', 'Young green okra selected for a tender texture.', 1900, 9, 65],
            ['Yangon cauliflower', 'Compact white cauliflower heads from peri-urban growers.', 2800, 8, 95],
            ['Meiktila onions', 'Aromatic dry onions suitable for everyday cooking.', 3200, 11, 120],
            ['Mon State cucumber', 'Cool, crunchy cucumbers picked at market size.', 1600, 5, 60],
            ['Shan long beans', 'Fresh long beans with a crisp bite and mild flavour.', 2100, 6, 70],
            ['Nay Pyi Taw pumpkin', 'Sweet orange pumpkin with firm flesh for curries.', 1700, 15, 110],
            ['Kachin mustard greens', 'Peppery mustard greens, freshly bundled from local plots.', 2000, 4, 55],
            ['Magway eggplant', 'Glossy purple eggplants with soft, creamy flesh.', 2300, 7, 85],
            ['Tanintharyi bitter gourd', 'Fresh bitter gourd selected for balanced size and firmness.', 2500, 5, 55],
            ['Sagaing green chilli', 'Bright green chillies with a lively, medium heat.', 5200, 3, 45],
        ],
        'Fruits' => [
            ['Mandalay Sein Ta Lone mango', 'Fragrant, golden Sein Ta Lone mangoes from central Myanmar.', 6500, 8, 100],
            ['Shan avocado', 'Creamy avocados grown in the cool southern Shan highlands.', 4800, 6, 80],
            ['Pyin Oo Lwin strawberries', 'Sweet-tart highland strawberries handled with care.', 12000, 4, 50],
            ['Mon State rambutan', 'Juicy red rambutan harvested at peak ripeness.', 5500, 8, 90],
            ['Ayeyarwady pomelo', 'Large, fragrant pomelo with gently sweet citrus segments.', 3800, 10, 100],
            ['Shan oranges', 'Bright citrus oranges with a refreshing balance of sweet and tart.', 4200, 7, 80],
            ['Bago papaya', 'Ripe, soft papaya with a mellow tropical sweetness.', 2300, 5, 70],
            ['Tanintharyi pineapple', 'Aromatic pineapple with golden flesh and lively sweetness.', 2500, 9, 100],
            ['Mawlamyine durian', 'Rich, fragrant durian from established Mon State orchards.', 15000, 5, 45],
            ['Kachin passion fruit', 'Tangy passion fruit with a bright, aromatic pulp.', 7000, 4, 50],
            ['Yangon guava', 'Crisp green guava with a clean, lightly sweet flavour.', 2800, 8, 95],
            ['Shan plums', 'Juicy highland plums with a pleasantly tart finish.', 5200, 6, 65],
            ['Mon State jackfruit', 'Golden jackfruit bulbs with a sweet tropical aroma.', 4500, 10, 85],
            ['Magway watermelon', 'Refreshing red-flesh watermelon harvested fully ripe.', 1300, 12, 120],
            ['Mandalay banana', 'Naturally sweet local bananas, ripened on the plant.', 1800, 7, 100],
            ['Nay Pyi Taw lime', 'Fresh fragrant limes for cooking, drinks and preserves.', 2600, 3, 40],
            ['Shan persimmon', 'Firm orange persimmons from cool highland orchards.', 6500, 5, 60],
        ],
        'Grains' => [
            ['Ayeyarwady Paw San rice', 'Aromatic Paw San rice milled from delta paddy.', 3200, 60, 400],
            ['Shan sticky rice', 'Locally grown glutinous rice for traditional meals.', 2800, 50, 350],
            ['Sagaing brown rice', 'Whole-grain brown rice with a nutty, hearty texture.', 3000, 45, 320],
            ['Bago broken rice', 'Clean broken rice suitable for porridge and daily cooking.', 1900, 55, 380],
            ['Magway sesame rice', 'Fragrant local rice cleaned and packed by the farm.', 2900, 42, 310],
            ['Mandalay maize grain', 'Dried maize kernels graded for household and feed use.', 1700, 70, 500],
            ['Shan red rice', 'Distinctive red rice grown in upland fields.', 3600, 35, 240],
            ['Ayeyarwady glutinous rice', 'Soft-cooking glutinous rice from delta growers.', 2750, 60, 420],
            ['Nay Pyi Taw sorghum', 'Drought-tolerant sorghum grain, cleaned and dried.', 2100, 65, 450],
            ['Monywa millet', 'Small golden millet grains for porridge and flour.', 2500, 30, 220],
            ['Shan black rice', 'Deep-coloured whole rice with a rich, chewy texture.', 4800, 28, 190],
            ['Pathein fragrant rice', 'Long-grain delta rice with a light natural aroma.', 3400, 75, 520],
            ['Meiktila wheat grain', 'Clean wheat kernels from central dry-zone farms.', 2300, 48, 300],
            ['Kachin upland rice', 'Locally cultivated upland rice with a firm grain.', 3300, 32, 220],
            ['Mandalay white maize', 'Sun-dried white maize kernels from local fields.', 1800, 80, 540],
            ['Bago parboiled rice', 'Parboiled rice that cooks into separate, hearty grains.', 3000, 70, 500],
            ['Magway pearl millet', 'Clean pearl millet grown in Myanmar’s dry zone.', 2400, 35, 260],
        ],
        'Beans & Pulses' => [
            ['Sagaing green gram', 'Clean green gram from central Myanmar farms.', 3900, 45, 330],
            ['Magway chickpeas', 'Firm chickpeas sorted and dried for curries or snacks.', 4200, 40, 300],
            ['Mandalay pigeon peas', 'Locally grown pigeon peas with a mild, earthy flavour.', 3500, 42, 310],
            ['Bago black gram', 'Clean black gram suitable for soups and traditional dishes.', 3700, 50, 360],
            ['Ayeyarwady butter beans', 'Creamy butter beans grown in delta fields.', 4400, 28, 210],
            ['Sagaing red kidney beans', 'Rich red beans sorted for even cooking.', 4600, 32, 230],
            ['Shan soybean', 'Locally grown soybeans, cleaned and ready for cooking.', 3100, 55, 400],
            ['Magway cowpeas', 'Drought-season cowpeas with a soft, creamy centre.', 3300, 47, 330],
            ['Monywa yellow peas', 'Mild yellow peas for soups, snacks and flour.', 3000, 38, 280],
            ['Bago mung dal', 'Split mung beans cleaned and packed by local growers.', 4100, 34, 240],
            ['Mandalay white chickpeas', 'Naturally dried white chickpeas with a tender cook.', 4300, 27, 200],
            ['Shan rice beans', 'Small red rice beans from upland mixed farms.', 3900, 25, 180],
            ['Ayeyarwady black-eyed peas', 'Mild black-eyed peas harvested from delta fields.', 3200, 40, 290],
            ['Sagaing lentils', 'Clean local lentils for everyday soups and curries.', 4800, 22, 160],
            ['Meiktila horse gram', 'Robust horse gram adapted to dry-zone cultivation.', 2900, 36, 250],
            ['Bago lima beans', 'Freshly dried lima beans with a buttery texture.', 4500, 25, 180],
            ['Magway moth beans', 'Small drought-season moth beans, carefully cleaned.', 3400, 30, 210],
        ],
        'Spices' => [
            ['Shan turmeric', 'Sun-dried turmeric fingers with a warm, earthy aroma.', 7500, 18, 120],
            ['Mandalay ginger', 'Fresh ginger roots with a bright, warming flavour.', 4800, 15, 100],
            ['Sagaing dried chilli', 'Carefully dried red chillies with a bold, smoky heat.', 9200, 14, 90],
            ['Magway coriander seed', 'Clean coriander seeds with a sweet citrus fragrance.', 5600, 22, 150],
            ['Shan garlic', 'Aromatic whole garlic bulbs from cool highland farms.', 7000, 20, 140],
            ['Mandalay lemongrass', 'Fresh lemon-scented stalks for broths and curries.', 2500, 8, 70],
            ['Bago black pepper', 'Sun-dried peppercorns with a warm, sharp flavour.', 11000, 12, 80],
            ['Rakhine bird eye chilli', 'Small, fiery bird eye chillies harvested by hand.', 12500, 6, 55],
            ['Mon galangal', 'Fragrant galangal roots for traditional soups.', 3900, 10, 80],
            ['Shan cumin seed', 'Earthy cumin seeds cleaned and dried at the farm.', 6800, 12, 90],
            ['Ayeyarwady shallots', 'Sweet, aromatic shallots from delta fields.', 3900, 25, 180],
            ['Taunggyi celery leaves', 'Fresh aromatic celery leaves picked in the highlands.', 3200, 4, 45],
            ['Magway dried turmeric', 'Clean dried turmeric slices from dry-zone farms.', 8200, 15, 100],
            ['Monywa ginger', 'Firm ginger roots with a lively, fresh aroma.', 4600, 12, 85],
            ['Mandalay mustard seed', 'Locally grown mustard seed with a gentle pungency.', 5200, 18, 130],
            ['Shan dried chilli flakes', 'Crushed sun-dried chillies packed for easy cooking.', 9800, 10, 70],
            ['Tanintharyi cardamom', 'Fragrant cardamom pods from southern forest-edge farms.', 14500, 7, 50],
        ],
        'Oilseed Crops' => [
            ['Magway groundnut', 'Dry-zone groundnuts cleaned and graded at source.', 4200, 45, 320],
            ['Mandalay sesame seed', 'Small-batch sesame seed with a rich nutty aroma.', 5600, 38, 270],
            ['Sagaing sunflower seed', 'Clean sunflower seed grown in central Myanmar.', 3600, 40, 300],
            ['Meiktila black sesame', 'Distinctive black sesame seed, carefully dried and sorted.', 6800, 25, 180],
            ['Magway white sesame', 'Golden white sesame seed from dry-zone farms.', 5900, 33, 250],
            ['Bago mustard seed', 'Oilseed mustard grown in rotation with delta crops.', 3100, 44, 310],
            ['Shan perilla seed', 'Aromatic perilla seed harvested from upland plots.', 7200, 16, 120],
            ['Mandalay peanut kernels', 'Shelled groundnut kernels sorted for size and freshness.', 5100, 30, 220],
            ['Sagaing linseed', 'Clean flaxseed from small central-region farms.', 6400, 18, 130],
            ['Magway sesame mix', 'Naturally mixed sesame seed, cleaned and farm packed.', 5700, 28, 210],
            ['Ayeyarwady sunflower kernels', 'Shelled sunflower kernels with a mild nutty flavour.', 4900, 22, 160],
            ['Meiktila groundnut kernels', 'Crisp dry-zone groundnut kernels, carefully graded.', 5000, 32, 240],
            ['Shan pumpkin seed', 'Cleaned pumpkin seeds from highland squash crops.', 8300, 14, 100],
            ['Mandalay safflower seed', 'Locally cultivated safflower seed, dried and sorted.', 3400, 20, 150],
            ['Magway sesame harvest', 'Aromatic sesame seed from seasonal smallholder harvests.', 5800, 30, 230],
            ['Sagaing groundnut', 'Well-dried groundnuts from central dry-zone growers.', 4100, 50, 360],
            ['Bago sunflower seed', 'Fresh season sunflower seed from delta-region farms.', 3700, 35, 250],
        ],
    ];

    public function run(): void
    {
        DemoAccounts::guard();
        if (! \Illuminate\Support\Facades\Schema::hasTable('products') || ! \Illuminate\Support\Facades\Schema::hasTable('product_images')) {
            throw new RuntimeException('Run the approved Product and Product Image migrations before ProductSeeder.');
        }
        $categories = Category::query()->whereIn('status', ['ACTIVE'])->get()->keyBy('name');
        $farmers = User::query()->where('role', User::ROLE_FARMER)->get()->filter(fn (User $farmer) => $farmer->canSell())->values();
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
            DB::transaction(function () use ($owner, $target, $definitions): void {
                $farmer = User::whereKey($owner->id)->lockForUpdate()->firstOrFail();
                if (! $farmer->canSell()) return;
                $existing = Product::withTrashed()->where('farmer_id', $farmer->id)->get();
                $existing->each(function (Product $product): void {
                    if (preg_match('/-demo-farmer-'.preg_quote((string) $product->farmer_id, '/').'$/', $product->slug)) {
                        $this->seedImages($product, 0, $product->name, $product->category?->name ?? '');
                    }
                });
                $names = $existing->pluck('name')->all();
                // Preserve owner-created and legacy seeded products, including soft-deleted rows.
                $remaining = max(0, $target - $existing->count());
                for ($slot = 0; $slot < count($definitions) && $remaining > 0; $slot++) {
                    $index = ($farmer->id * 7 + $slot) % count($definitions);
                    [$categoryName, $name, $description, $price, $stock, $upperStock] = $definitions[$index];
                    if (in_array($name, $names, true)) continue;
                    $category = Category::where('name', $categoryName)->lockForUpdate()->first();
                    if (! $category || $category->status !== Category::STATUS_ACTIVE) continue;
                    $stableSlug = Str::slug($name).'-demo-farmer-'.$farmer->id;
                    if (Product::withTrashed()->where('slug', $stableSlug)->exists()) {
                        throw new RuntimeException('A reserved demo product slug is already in use.');
                    }
                    $stockValue = $slot % 10 === 2 ? 0 : $stock + (($farmer->id + $slot * 17) % max(1, $upperStock - $stock + 1));
                    $product = new Product([
                        'slug' => $stableSlug, 'category_id' => $category->id,
                        'name' => $name, 'description' => $description,
                        'price_mmk_per_kg' => (string) $price,
                        'stock_kg' => sprintf('%d.00', $stockValue),
                        'status' => $slot % 5 === 0 ? 'INACTIVE' : 'ACTIVE',
                    ]);
                    $product->farmer_id = $farmer->id;
                    $product->save();
                    $this->seedImages($product, $index, $name, $categoryName);
                    $names[] = $name;
                    $remaining--;
                }
            });
        }
    }

    private function seedImages(Product $product, int $index, string $name, string $category): void
    {
        // Only our reserved demo slug and demo image paths may be refreshed.
        $photoKey = match ($name) {
            'Mandalay Sein Ta Lone mango' => 'mango',
            'Inle Lake tomatoes' => 'tomato',
            'Magway white sesame' => 'white-sesame',
            'Meiktila black sesame' => 'black-sesame',
            default => null,
        };
        if ($photoKey && $product->slug === Str::slug($name).'-demo-farmer-'.$product->farmer_id) {
            $images = $product->images()->orderBy('position')->get();
            if ($images->every(fn ($image) => preg_match('~^products/'.preg_quote((string) $product->id, '~').'/demo-\d{3}-\d+\.jpg$~', $image->path))) {
                $photos = [1, 2];
                foreach ($photos as $position => $variation) {
                    $source = database_path('seeders/assets/products/'.$photoKey.'-'.$variation.'.webp');
                    if (! is_file($source)) throw new RuntimeException('Missing crop photo: '.$source);
                    $path = 'products/'.$product->id.'/demo-'.$photoKey.'-'.$variation.'.webp';
                    if (! Storage::disk('public')->exists($path)) Storage::disk('public')->put($path, file_get_contents($source));
                    $image = $images->get($position);
                    if ($image) $image->update(['path' => $path, 'position' => $position, 'is_main' => $position === 0]);
                    else $product->images()->create(['path' => $path, 'position' => $position, 'is_main' => $position === 0]);
                }
                $images->skip(count($photos))->each(fn ($image) => $image->delete());
                return;
            }
        }
        if ($product->images()->exists()) return;
        $folder = 'products/'.$product->id;
        $paths = [];
        $imageCount = 1 + ($index % 3);
        for ($position = 0; $position < $imageCount; $position++) {
            $path = $folder.'/demo-'.sprintf('%03d', $index + 1).'-'.($position + 1).'.jpg';
            $paths[] = $path;
            if (! Storage::disk('public')->exists($path)) {
                $this->writeCropImage($path, $name, $category, $position);
            }
        }
        foreach ($paths as $position => $path) {
            $product->images()->create(['path' => $path, 'position' => $position, 'is_main' => $position === 0]);
        }
    }

    private function writeCropImage(string $path, string $name, string $category, int $variant): void
    {
        $image = imagecreatetruecolor(640, 480);
        if ($image === false) throw new RuntimeException('Unable to create synthetic crop demo image.');
        $palette = [
            'Vegetables' => [65, 125, 65], 'Fruits' => [190, 115, 45], 'Grains' => [185, 155, 75],
            'Beans & Pulses' => [105, 125, 65], 'Spices' => [175, 85, 45], 'Oilseed Crops' => [155, 145, 65],
        ];
        [$r, $g, $b] = $palette[$category];
        $background = imagecolorallocate($image, 244, 239, 218);
        $accent = imagecolorallocate($image, max(0, $r - 25), max(0, $g - 20), max(0, $b - 20));
        $leaf = imagecolorallocate($image, 54, 112, 58);
        imagefill($image, 0, 0, $background);
        imagefilledellipse($image, 320 + (($variant % 3) - 1) * 35, 245, 190, 150, $accent);
        imagefilledellipse($image, 265, 205, 100, 65, $leaf);
        imagefilledellipse($image, 370, 205, 100, 65, $leaf);
        imagestring($image, 5, 24, 28, strtoupper($category), imagecolorallocate($image, 55, 65, 48));
        $label = substr($name, 0, 48);
        imagestring($image, 4, 24, 435, $label, imagecolorallocate($image, 48, 52, 40));
        $temporary = tempnam(sys_get_temp_dir(), 'agrimarket-product-');
        if ($temporary === false || ! imagejpeg($image, $temporary, 88)) throw new RuntimeException('Unable to render synthetic crop demo image.');
        imagedestroy($image);
        try {
            $stream = fopen($temporary, 'rb');
            try { if (! Storage::disk('public')->put($path, $stream)) throw new RuntimeException('Unable to store synthetic crop demo image.'); }
            finally { if (is_resource($stream)) fclose($stream); }
        } finally { @unlink($temporary); }
    }
}
