<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\MarketplaceNotifications;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class ProductReviewSeeder extends Seeder
{
    private const RATINGS = [5, 4, 4, 5, 3, 5, 2, 4, 1, 5];

    public function run(): void
    {
        // Direct runs are local-only; review events are suppressed and only in-app notifications are seeded.
        DemoAccounts::guard();
        foreach (['orders', 'order_items', 'order_status_histories', 'reviews'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Run the approved migrations before ProductReviewSeeder: {$table} is missing.");
            }
        }

        $tokens = array_map(fn (int $index) => self::demoOrderToken($index), range(0, 359));
        $orders = Order::query()->whereIn('checkout_token', $tokens)
            ->where('status', 'DELIVERED')
            ->whereHas('customer', fn ($query) => $query->where('role', User::ROLE_CUSTOMER)
                ->where('account_status', User::STATUS_ACTIVE))
            ->with(['customer', 'items.product.category', 'items.review', 'statusHistories'])
            ->get();

        if ($orders->isEmpty()) {
            throw new RuntimeException('No eligible delivered demo orders exist. Run OrderWorkflowSeeder locally first.');
        }

        $eligible = $orders->flatMap(function (Order $order) {
            $deliveredAt = $order->statusHistories->firstWhere('to_status', 'DELIVERED')?->created_at;
            if (! $deliveredAt || $deliveredAt->isFuture()) return collect();

            return $order->items
                ->filter(fn ($item) => $item->product?->category !== null)
                ->map(fn ($item) => ['item' => $item, 'customer_id' => $order->customer_id, 'delivered_at' => $deliveredAt]);
        });
        $byProduct = $eligible->groupBy(fn ($entry) => $entry['item']->product_id)
            ->sortByDesc(fn ($items) => $items->count());
        if ($byProduct->count() < 2) {
            throw new RuntimeException('At least two eligible purchased products are required to leave some products unreviewed.');
        }

        // Reserve an untouched product when possible; existing reviews are never deleted or changed.
        $unreviewedId = $byProduct->filter(fn ($items) => $items->every(fn ($entry) => $entry['item']->review === null))
            ->keys()->last();
        $selected = $byProduct->except($unreviewedId === null ? [] : [$unreviewedId])
            ->take(min(40, max(1, (int) ceil($byProduct->count() * 0.65))));

        $created = 0;
        $existing = 0;
        $ratingCounts = array_fill_keys(range(1, 5), 0);
        $sequence = 0;
        $notificationReviewIds = [];
        DB::transaction(function () use ($selected, &$created, &$existing, &$ratingCounts, &$sequence, &$notificationReviewIds): void {
            foreach ($selected as $entries) {
                $previousRating = null;
                foreach ($entries->sortBy(fn ($entry) => $entry['item']->id)->take(5) as $entry) {
                    $item = $entry['item'];
                    if ($item->review) {
                        $existing++;
                        $notificationReviewIds[] = $item->review->id;
                        continue;
                    }

                    $rating = self::RATINGS[$sequence % count(self::RATINGS)];
                    $sequence++;
                    if ($rating === $previousRating) $rating = $rating === 5 ? 4 : 5;
                    $previousRating = $rating;
                    $reviewedAt = $entry['delivered_at']->copy()
                        ->addMinutes(30 + (($item->id * 17) % 4320));
                    if ($reviewedAt->isFuture()) $reviewedAt = now();

                    $review = Review::withoutEvents(fn () => Review::unguarded(fn () => Review::query()->createOrFirst(
                        ['order_item_id' => $item->id],
                        [
                            'customer_id' => $entry['customer_id'],
                            'rating' => $rating,
                            'comment' => self::comment($item->product->category->name, $item->product->name, $rating),
                            'is_hidden' => false,
                            'created_at' => $reviewedAt,
                            'updated_at' => $reviewedAt,
                        ],
                    )));
                    $notificationReviewIds[] = $review->id;
                    if ($review->wasRecentlyCreated) {
                        $created++;
                        $ratingCounts[$rating]++;
                    } else {
                        $existing++;
                    }
                }
            }
        });

        $notifier = app(MarketplaceNotifications::class);
        Review::query()->whereIn('id', $notificationReviewIds)->with('orderItem.order')->get()
            ->each(fn (Review $review) => Carbon::withTestNow($review->created_at, fn () => $notifier->review($review)));

        $this->command?->info('Product reviews: '.$created.' created, '.$existing.' existing preserved; '
            .$selected->count().' products selected from '.$byProduct->count().' eligible products.');
        $this->command?->info('New review ratings: '.collect($ratingCounts)
            ->map(fn ($count, $rating) => $rating.'★='.$count)->implode(', '));
        if ($unreviewedId === null) {
            $this->command?->warn('All eligible purchased products already had reviews; an unreviewed product could not be guaranteed.');
        }
    }

    private static function demoOrderToken(int $index): string
    {
        $hex = substr(hash('sha256', 'agrimarket-order-workflow-demo-v1-'.($index + 1)), 0, 32);
        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-4'.substr($hex, 13, 3)
            .'-a'.substr($hex, 17, 3).'-'.substr($hex, 20, 12);
    }

    private static function comment(string $category, string $name, int $rating): string
    {
        $type = match (strtolower($category)) {
            'vegetables' => 'vegetables',
            'fruits' => 'fruits',
            'grains' => 'grains',
            'bean', 'beans & pulses' => 'beans',
            'spices' => 'spices',
            'oilseed crops' => 'oilseeds',
            default => 'crops',
        };

        $observation = match ($type) {
            'vegetables' => [
                5 => 'crisp and fresh for our family meal', 4 => 'fresh and cooked well',
                3 => 'usable, though a few pieces were softer than expected',
                2 => 'less crisp than I expected for the price', 1 => 'too soft for the dish I planned',
            ],
            'fruits' => [
                5 => 'sweet and ready to eat', 4 => 'flavourful with only a little uneven ripeness',
                3 => 'pleasant, though some pieces needed another day to ripen',
                2 => 'more unevenly ripe than I expected', 1 => 'not ripe enough for our table',
            ],
            'grains' => [
                5 => 'clean and cooked evenly', 4 => 'good for our everyday meals',
                3 => 'fine after an extra rinse', 2 => 'less evenly sorted than expected',
                1 => 'too uneven for the recipe I planned',
            ],
            'beans' => [
                5 => 'well sorted and softened nicely after soaking', 4 => 'good in our bean curry',
                3 => 'usable, though the beans varied in size',
                2 => 'needed more sorting before cooking', 1 => 'too uneven for the dish I planned',
            ],
            'spices' => [
                5 => 'aromatic and lively in our cooking', 4 => 'fragrant and useful in our curry',
                3 => 'usable, though the aroma was milder than expected',
                2 => 'less fragrant than I expected', 1 => 'too mild for the recipe I planned',
            ],
            'oilseeds' => [
                5 => 'clean and nutty after toasting', 4 => 'good for our home cooking',
                3 => 'usable after an extra rinse and sorting',
                2 => 'needed more cleaning than expected', 1 => 'too uneven for the recipe I planned',
            ],
            default => [
                5 => 'fresh and matched the listing', 4 => 'good for our meal',
                3 => 'usable but could have been better sorted',
                2 => 'less consistent than expected', 1 => 'not suitable for the dish I planned',
            ],
        };

        return 'The '.$name.' was '.$observation[$rating].'.';
    }
}
