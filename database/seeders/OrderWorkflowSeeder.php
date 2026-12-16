<?php

namespace Database\Seeders;

use App\Models\DeliveryAssignment;
use App\Models\DeliveryFee;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OrderWorkflowSeeder extends Seeder
{
    private const TOWNSHIPS = ['Hlaing', 'Kamayut', 'Sanchaung', 'Bahan', 'Yankin', 'Mayangone', 'Insein', 'Tamwe', 'Thingangyun', 'South Okkalapa'];

    // The four live tasks are deliberately singletons; the generated unique keys also enforce this.
    private const SCENARIOS = [
        'pending' => 60, 'packing' => 55, 'ready' => 50, 'delivered' => 111,
        'rejected' => 25, 'cancelled' => 20, 'mock_failed' => 15,
        'refunded' => 10, 'offer_rejected' => 5, 'offer_expired' => 5,
        'offer_pending' => 1, 'assigned' => 1, 'picked_up' => 1, 'in_transit' => 1,
    ];

    public function run(): void
    {
        DemoAccounts::guard();
        foreach (['orders', 'order_items', 'payments', 'delivery_assignments', 'delivery_fees', 'products', 'order_status_histories'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Run the approved migrations before OrderWorkflowSeeder: {$table} is missing.");
            }
        }

        $customers = $this->demoUsers(User::ROLE_CUSTOMER, 250)
            ->filter(fn (User $user) => $user->isActive() && $user->email_verified_at && $user->address && in_array($user->township, self::TOWNSHIPS, true))->values();
        $farmers = $this->demoUsers(User::ROLE_FARMER, 65)
            ->filter(fn (User $user) => $user->canSell() && $user->farmerProfile?->farm_address)->values();
        $products = Product::query()->purchasable()->whereIn('farmer_id', $farmers->pluck('id'))
            ->where('slug', 'like', '%-demo-farmer-%')->orderBy('id')->get()
            ->filter(fn (Product $product) => str_ends_with($product->slug, '-demo-farmer-'.$product->farmer_id))
            ->groupBy('farmer_id');
        $farmers = $farmers->filter(fn (User $user) => ($products[$user->id] ?? collect())->count() >= 3)->values();
        $agents = $this->demoUsers(User::ROLE_DELIVERY_AGENT, 15)
            ->filter(fn (User $user) => $user->isActive() && $user->is_online)->values();
        $admin = User::query()->where('email', DemoAccounts::email(User::ROLE_ADMIN, 1))
            ->where('role', User::ROLE_ADMIN)->first();
        $fee = DeliveryFee::query()->find(1)?->amount_mmk;
        if ($customers->isEmpty() || $farmers->isEmpty() || $agents->count() < 4 || ! $admin?->isActive() || $fee === null) {
            throw new RuntimeException('Eligible demo customers, farmers, four online agents, Admin, and delivery fee are required.');
        }

        $plan = [];
        foreach (self::SCENARIOS as $scenario => $count) {
            array_push($plan, ...array_fill(0, $count, $scenario));
        }
        if (count($plan) !== 360) throw new RuntimeException('Order workflow plan must contain 360 orders.');

        $indices = range(0, count($plan) - 1);
        $priority = fn (int $index) => match ($plan[($index * 73) % count($plan)]) {
            'offer_pending' => 2,
            'assigned', 'picked_up', 'in_transit' => 1,
            default => 0,
        };
        usort($indices, fn (int $a, int $b) => ($priority($a) <=> $priority($b)) ?: ($a <=> $b));
        foreach ($indices as $i) {
            // A coprime stride distributes statuses throughout the historical series.
            $scenario = $plan[($i * 73) % count($plan)];
            $token = $this->token($i);
            if (Order::query()->where('checkout_token', $token)->exists()) continue;
            $this->createOrder($i, $scenario, $token, $customers, $farmers, $products, $agents, $admin, (string) $fee);
        }

        $this->validateDemoOrders();
    }

    private function createOrder(int $i, string $scenario, string $token, $customers, $farmers, $products, $agents, User $admin, string $fee): void
    {
        DB::transaction(function () use ($i, $scenario, $token, $customers, $farmers, $products, $agents, $admin, $fee): void {
            if (Order::query()->where('checkout_token', $token)->exists()) return;

            $customer = $customers[($i * 37 + intdiv($i, 9)) % $customers->count()];
            $farmer = $farmers[($i * 17 + intdiv($i, 7)) % $farmers->count()];
            $candidates = $products[$farmer->id]->values();
            $chosen = [];
            $target = 1 + ($i * 7) % 3;
            foreach (range(0, $target - 1) as $j) {
                $candidate = $candidates[($i * 11 + $j * 13) % $candidates->count()];
                if (isset($chosen[$candidate->id])) continue;
                $quarters = 1 + ($i + $j * 5) % 8;
                $quantity = sprintf('%d.%02d', intdiv($quarters, 4), ($quarters % 4) * 25);
                $chosen[$candidate->id] = [$quantity, $candidate];
            }
            ksort($chosen);
            $items = [];
            $subtotal = 0;
            foreach ($chosen as $productId => [$quantity]) {
                $product = Product::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
                $reserved = (string) DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('order_items.product_id', $productId)->where('orders.status', 'PENDING')
                    ->selectRaw('COALESCE(SUM(order_items.quantity_kg), 0) AS reserved')->value('reserved');
                if (bccomp(bcsub((string) $product->stock_kg, $reserved, 2), $quantity, 2) < 0) continue;
                $line = (int) bcadd(bcmul((string) $product->price_mmk_per_kg, $quantity, 2), '0.50', 0);
                $items[] = [$product, $quantity, $line];
                $subtotal += $line;
            }
            if (! $items) throw new RuntimeException("Insufficient unreserved stock for demo order {$i}.");

            // A seeded product or category may be newer than the farmer's approval.
            // Never place an order before every selected item was purchasable.
            $approvedAt = $farmer->latestKycSubmission()->first()?->reviewed_at;
            if (! $approvedAt) throw new RuntimeException('An approved demo farmer is missing the review timestamp.');
            $eligibleSince = $customer->created_at->copy();
            foreach ([$customer->email_verified_at, $farmer->created_at, $farmer->farmerProfile->created_at, $approvedAt] as $date) {
                if ($date && $date->greaterThan($eligibleSince)) $eligibleSince = $date->copy();
            }
            foreach ($items as [$product]) {
                foreach ([$product->created_at, $product->category?->created_at] as $date) {
                    if ($date && $date->greaterThan($eligibleSince)) $eligibleSince = $date->copy();
                }
            }
            $clock = now();
            if ($eligibleSince->greaterThan($clock)) {
                throw new RuntimeException("Demo order {$i} has a future eligibility date.");
            }
            $minimumMinutes = [
                'pending' => 0, 'rejected' => 12, 'cancelled' => 12, 'mock_failed' => 12,
                'packing' => 12, 'ready' => 57, 'refunded' => 52,
                'offer_pending' => 76, 'offer_rejected' => 80, 'offer_expired' => 80,
                'assigned' => 77, 'picked_up' => 100, 'in_transit' => 107, 'delivered' => 175,
            ];
            $availableMinutes = max(0, $eligibleSince->diffInMinutes($clock, false));
            if ($availableMinutes < $minimumMinutes[$scenario]) {
                $scenario = $availableMinutes >= 57 ? 'ready' : ($availableMinutes >= 12 ? 'packing' : 'pending');
            }
            $live = in_array($scenario, ['offer_pending', 'assigned', 'picked_up', 'in_transit'], true);
            $latestPlaced = $clock->copy()->subMinutes($minimumMinutes[$scenario]);
            $desiredPlaced = match (true) {
                $live => $latestPlaced->copy(),
                $scenario === 'pending' => $clock->copy()->subHours(1 + ($i * 7) % 72),
                $scenario === 'packing' => $clock->copy()->subHours(2 + ($i * 11) % 120),
                $scenario === 'ready' => $clock->copy()->subHours(3 + ($i * 13) % 168),
                default => $clock->copy()->subDays(1 + ($i * 47) % 175)->subHours(($i * 11) % 20)->subMinutes(($i * 13) % 60),
            };
            $placed = $desiredPlaced->lessThan($eligibleSince) ? $eligibleSince->copy() : $desiredPlaced;
            if ($placed->greaterThan($latestPlaced)) $placed = $latestPlaced;
            $accepted = $placed->copy()->addMinutes(12);
            $ready = $accepted->copy()->addMinutes(45);
            $offerTime = $scenario === 'offer_pending' ? $clock->copy()->subMinute() : $ready->copy()->addMinutes(18);
            $deliveryTime = $offerTime->copy()->addMinutes(100);
            $method = in_array($scenario, ['mock_failed', 'refunded'], true) || $i % 3 === 0 ? 'MOCK_ONLINE' : 'COD';
            $deducted = ! in_array($scenario, ['pending', 'rejected', 'cancelled', 'mock_failed'], true);

            $status = match ($scenario) {
                'pending' => 'PENDING', 'packing' => 'PACKING',
                'ready', 'offer_rejected', 'offer_expired', 'offer_pending' => 'READY_FOR_PICKUP',
                'assigned' => 'ASSIGNED', 'picked_up' => 'PICKED_UP', 'in_transit' => 'IN_TRANSIT',
                'delivered' => 'DELIVERED', 'rejected' => 'REJECTED',
                default => 'CANCELLED',
            };
            $paymentStatus = match ($scenario) {
                'rejected', 'cancelled' => 'CANCELLED',
                'mock_failed' => 'FAILED', 'refunded' => 'REFUNDED',
                'delivered' => 'PAID',
                default => $method === 'MOCK_ONLINE' && $deducted ? 'PAID' : 'PENDING',
            };
            $changed = match ($scenario) {
                'pending' => $placed,
                'rejected', 'cancelled', 'mock_failed' => $accepted,
                'packing' => $accepted,
                'ready' => $ready,
                'offer_rejected', 'offer_expired', 'offer_pending' => $offerTime,
                'assigned' => $offerTime->copy()->addMinutes(2),
                'picked_up' => $offerTime->copy()->addMinutes(25),
                'in_transit' => $offerTime->copy()->addMinutes(32),
                'delivered' => $deliveryTime,
                default => $accepted->copy()->addMinutes(40),
            };
            $order = Order::query()->create([
                'customer_id' => $customer->id, 'farmer_id' => $farmer->id, 'checkout_token' => $token,
                'status' => $status, 'payment_method' => $method, 'subtotal_mmk' => $subtotal,
                'delivery_fee_mmk' => $fee, 'total_mmk' => bcadd((string) $subtotal, $fee, 0),
                'customer_name' => $customer->full_name, 'customer_phone' => $customer->phone,
                'delivery_address' => $customer->address, 'delivery_township' => $customer->township,
                'farmer_name' => $farmer->full_name, 'farmer_phone' => $farmer->phone,
                'pickup_address' => $farmer->farmerProfile->farm_address,
                'pickup_township' => $farmer->farmerProfile->township,
            ]);
            $order->forceFill([
                'cancellation_reason' => $scenario === 'refunded' ? 'Admin cancelled before delivery (synthetic demo).' : ($scenario === 'cancelled' ? 'Customer cancelled before confirmation (synthetic demo).' : null),
                'stock_deducted_at' => $deducted ? $accepted : null,
                'created_at' => $placed, 'updated_at' => $changed,
            ])->saveQuietly();

            foreach ($items as [$product, $quantity, $line]) {
                $item = $order->items()->create([
                    'product_id' => $product->id, 'product_name' => $product->name,
                    'unit_price_mmk_per_kg' => $product->price_mmk_per_kg,
                    'quantity_kg' => $quantity, 'subtotal_mmk' => $line,
                ]);
                $item->forceFill(['created_at' => $placed, 'updated_at' => $placed])->saveQuietly();
                if ($deducted) {
                    $product->stock_kg = bcsub((string) $product->stock_kg, $quantity, 2);
                    $product->save();
                }
            }

            $paidAt = in_array($paymentStatus, ['PAID', 'REFUNDED'], true)
                ? ($method === 'COD' ? $deliveryTime : $accepted) : null;
            $payment = $order->payment()->create([
                'method' => $method, 'status' => $paymentStatus, 'amount_mmk' => $order->total_mmk,
                'reference' => $paidAt && $method === 'MOCK_ONLINE' ? 'MOCK-DEMO-'.sprintf('%04d', $i + 1) : null,
                'paid_at' => $paidAt,
                'refunded_at' => $paymentStatus === 'REFUNDED' ? $changed : null,
            ]);
            $payment->forceFill(['created_at' => $placed, 'updated_at' => $changed])->saveQuietly();

            if (in_array($scenario, ['offer_pending', 'assigned', 'picked_up', 'in_transit', 'delivered', 'offer_rejected', 'offer_expired'], true)) {
                $active = $live;
                $agent = $active
                    ? $agents->first(fn (User $user) => ! DeliveryAssignment::query()->where('agent_id', $user->id)->whereIn('status', ['PENDING', 'ACCEPTED'])->exists())
                    : $agents[$i % $agents->count()];
                if (! $agent) throw new RuntimeException('Four free online demo agents are required for active demo tasks.');
                $assignmentStatus = match ($scenario) {
                    'offer_pending' => 'PENDING', 'offer_rejected' => 'REJECTED',
                    'offer_expired' => 'EXPIRED', 'delivered' => 'COMPLETED', default => 'ACCEPTED',
                };
                $ended = match ($assignmentStatus) {
                    'REJECTED', 'EXPIRED' => $offerTime->copy()->addMinutes(5),
                    'COMPLETED' => $deliveryTime,
                    default => null,
                };
                $assignment = $order->deliveryAssignments()->create([
                    'agent_id' => $agent->id, 'offered_by_admin_id' => $admin->id,
                    'status' => $assignmentStatus, 'offered_at' => $offerTime,
                    'expires_at' => $offerTime->copy()->addMinutes(5),
                    'accepted_at' => in_array($assignmentStatus, ['ACCEPTED', 'COMPLETED'], true) ? $offerTime->copy()->addMinutes(2) : null,
                    'ended_at' => $ended,
                    'reason' => $assignmentStatus === 'REJECTED' ? 'Agent could not take this route (synthetic demo).' : null,
                ]);
                $assignment->forceFill(['created_at' => $offerTime, 'updated_at' => $ended ?? $changed])->saveQuietly();
            }

            // New demo orders have a complete synthetic, chronological workflow.
            // Existing orders are skipped above; their missing dates are never reconstructed.
            $events = [['PENDING', $placed, $customer->id]];
            if ($deducted) {
                $events[] = ['CONFIRMED', $accepted, $farmer->id];
                $events[] = ['PACKING', $accepted, null];
                if (in_array($status, ['READY_FOR_PICKUP', 'ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                    $events[] = ['READY_FOR_PICKUP', $ready, $farmer->id];
                }
                if (in_array($status, ['ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                    $events[] = ['ASSIGNED', $offerTime->copy()->addMinutes(2), $agent->id];
                }
                if (in_array($status, ['PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                    $events[] = ['PICKED_UP', $offerTime->copy()->addMinutes(25), $agent->id];
                }
                if (in_array($status, ['IN_TRANSIT', 'DELIVERED'], true)) {
                    $events[] = ['IN_TRANSIT', $offerTime->copy()->addMinutes(32), $agent->id];
                }
                if ($status === 'DELIVERED') $events[] = ['DELIVERED', $deliveryTime, $agent->id];
            }
            if (in_array($status, ['REJECTED', 'CANCELLED'], true)) {
                $actor = match ($scenario) {
                    'rejected' => $farmer->id, 'cancelled' => $customer->id,
                    'refunded' => $admin->id, default => null,
                };
                $events[] = [$status, $changed, $actor];
            }
            $previous = null;
            $previousTime = null;
            foreach ($events as [$to, $at, $actor]) {
                if ($at->lt($placed) || $at->isFuture() || ($previousTime && $at->lt($previousTime))) {
                    throw new RuntimeException('Invalid demo order history chronology.');
                }
                $order->statusHistories()->create([
                    'from_status' => $previous, 'to_status' => $to,
                    'changed_by' => $actor, 'created_at' => $at,
                ]);
                $previous = $to;
                $previousTime = $at;
            }
            if ($previous !== $order->status) throw new RuntimeException('Demo history must end at the current order status.');
        }, 3);
    }

    private function validateDemoOrders(): void
    {
        $tokens = array_map(fn (int $i) => $this->token($i), range(0, 359));
        $orders = Order::query()->whereIn('checkout_token', $tokens)
            ->with(['customer', 'farmer', 'items.product', 'payment', 'deliveryAssignments.agent'])->get();
        if ($orders->count() !== 360) throw new RuntimeException('Demo order count is incomplete.');
        foreach ($orders as $order) {
            $itemTotal = '0';
            $earliest = $order->customer->created_at->copy();
            foreach ([$order->customer->email_verified_at, $order->farmer->created_at,
                $order->farmer->farmerProfile?->created_at,
                $order->farmer->latestKycSubmission()->first()?->reviewed_at] as $date) {
                if ($date && $date->greaterThan($earliest)) $earliest = $date->copy();
            }
            foreach ($order->items as $item) {
                $itemTotal = bcadd($itemTotal, (string) $item->subtotal_mmk, 0);
                $expectedLine = bcadd(bcmul((string) $item->unit_price_mmk_per_kg, (string) $item->quantity_kg, 2), '0.50', 0);
                if (bccomp($expectedLine, (string) $item->subtotal_mmk, 0) !== 0) {
                    throw new RuntimeException("Demo order {$order->id} has an invalid item subtotal.");
                }
                foreach ([$item->product?->created_at, $item->product?->category?->created_at] as $date) {
                    if ($date && $date->greaterThan($earliest)) $earliest = $date->copy();
                }
            }
            if ($order->created_at->lessThan($earliest) || $order->created_at->isFuture() ||
                ($order->payment?->paid_at && $order->payment->paid_at->lessThan($order->created_at)) ||
                ($order->payment?->refunded_at && (! $order->payment->paid_at || $order->payment->refunded_at->lessThan($order->payment->paid_at))) ||
                $order->deliveryAssignments->contains(fn ($assignment) =>
                    $assignment->offered_at->lessThan($order->created_at) ||
                    ($assignment->accepted_at && $assignment->accepted_at->lessThan($assignment->offered_at)) ||
                    ($assignment->ended_at && $assignment->ended_at->lessThan($assignment->offered_at)) ||
                    $assignment->offered_at->isFuture())) {
                throw new RuntimeException("Demo order {$order->id} has an invalid event chronology.");
            }
            if ($order->items->isEmpty() || ! $order->payment || $order->payment->method !== $order->payment_method ||
                bccomp((string) $order->payment->amount_mmk, (string) $order->total_mmk, 0) !== 0 ||
                bccomp($itemTotal, (string) $order->subtotal_mmk, 0) !== 0 ||
                bccomp(bcadd((string) $order->subtotal_mmk, (string) $order->delivery_fee_mmk, 0), (string) $order->total_mmk, 0) !== 0 ||
                $order->items->contains(fn ($item) => $item->product?->farmer_id !== $order->farmer_id)) {
                throw new RuntimeException("Demo order {$order->id} failed amount or ownership validation.");
            }
            $expectedStockDeduction = ! in_array($order->status, ['PENDING', 'REJECTED'], true)
                && ! in_array($order->payment->status, ['FAILED', 'CANCELLED'], true);
            if (($order->stock_deducted_at !== null) !== $expectedStockDeduction) {
                throw new RuntimeException("Demo order {$order->id} has inconsistent stock deduction state.");
            }
        }

        $active = DeliveryAssignment::query()->whereIn('order_id', $orders->pluck('id'))
            ->whereIn('status', ['PENDING', 'ACCEPTED'])->with('agent')->get();
        if ($active->pluck('agent_id')->unique()->count() !== $active->count() ||
            $active->pluck('order_id')->unique()->count() !== $active->count() ||
            $active->contains(fn ($assignment) => ! $assignment->agent?->isActive() || ! $assignment->agent->is_online) ||
            Product::query()->whereIn('id', $orders->flatMap(fn ($order) => $order->items->pluck('product_id'))->unique())
                ->where('stock_kg', '<', 0)->exists()) {
            throw new RuntimeException('Demo stock or active assignment integrity check failed.');
        }
        $reservations = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', 'PENDING')->whereIn('order_items.product_id', $orders->flatMap(fn ($order) => $order->items->pluck('product_id'))->unique())
            ->groupBy('order_items.product_id')->selectRaw('order_items.product_id, SUM(order_items.quantity_kg) AS reserved')->get();
        foreach ($reservations as $reservation) {
            $stock = Product::query()->whereKey($reservation->product_id)->value('stock_kg');
            if (bccomp((string) $stock, (string) $reservation->reserved, 2) < 0) {
                throw new RuntimeException("Demo product {$reservation->product_id} is over-reserved.");
            }
        }

        if ($this->command) {
            $this->command->info('Order workflow demo: '.$orders->count().' orders, '.$orders->sum(fn ($order) => $order->items->count()).' items, '.$orders->count().' payments, '.$orders->sum(fn ($order) => $order->deliveryAssignments->count()).' assignment records.');
            foreach (['orders' => $orders->countBy('status'), 'payments' => $orders->map(fn ($order) => $order->payment)->countBy('status'), 'assignments' => $orders->flatMap(fn ($order) => $order->deliveryAssignments)->countBy('status')] as $name => $distribution) {
                $this->command->info(ucfirst($name).' statuses: '.$distribution->map(fn ($count, $status) => $status.'='.$count)->implode(', '));
            }
            foreach (['PENDING', 'PACKING', 'READY_FOR_PICKUP', 'ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'REJECTED', 'CANCELLED'] as $status) {
                $example = $orders->firstWhere('status', $status);
                if ($example) {
                    $this->command->info($status.' example: order #'.$example->id.'; customer='.$example->customer?->email.'; farmer='.$example->farmer?->email.'; agent='.($example->deliveryAssignments->first()?->agent?->email ?? 'none'));
                }
            }
        }
    }

    private function demoUsers(string $role, int $count)
    {
        $emails = array_map(fn (int $n) => DemoAccounts::email($role, $n), range(1, $count));
        return User::query()->where('role', $role)->whereIn('email', $emails)->orderBy('id')->get();
    }

    private function token(int $i): string
    {
        $hex = substr(hash('sha256', 'agrimarket-order-workflow-demo-v1-'.($i + 1)), 0, 32);
        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-4'.substr($hex, 13, 3).'-a'.substr($hex, 17, 3).'-'.substr($hex, 20, 12);
    }
}
