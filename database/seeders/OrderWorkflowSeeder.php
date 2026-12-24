<?php

namespace Database\Seeders;

use App\Models\DeliveryAssignment;
use App\Models\DeliveryFee;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\MarketplaceNotifications;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class OrderWorkflowSeeder extends Seeder
{
    private const ORIGINAL_ORDER_COUNT = 360;
    private const TOWNSHIPS = ['Hlaing', 'Kamayut', 'Sanchaung', 'Bahan', 'Yankin', 'Mayangone', 'Insein', 'Tamwe', 'Thingangyun', 'South Okkalapa'];

    // The original five live tasks are deliberately singletons; generated unique keys also enforce this.
    private const SCENARIOS = [
        'pending' => 60, 'packing' => 55, 'ready' => 50, 'delivered' => 98,
        'rejected' => 25, 'cancelled' => 20, 'mock_failed' => 15,
        'refunded' => 10, 'offer_rejected' => 5, 'offer_expired' => 5,
        'offer_pending' => 1, 'assigned' => 1, 'picked_up' => 1, 'in_transit' => 1,
        'delivered_retry' => 5, 'delivered_reassigned' => 4,
        'cancelled_after_return' => 3, 'failed_in_transit' => 1,
    ];

    // Appended after the original 360 stable checkout tokens, so reseeding never
    // changes an existing demo order's planned scenario or historical records.
    private const RECOVERY_SCENARIOS = [
        'one_failure_same_agent_delivered' => 2,
        'one_failure_other_agent_delivered' => 2,
        'two_failures_same_agent_delivered' => 2,
        'two_failures_other_agent_delivered' => 2,
        'three_failures_cod_finalized' => 2,
        // Together with the original failed_in_transit case, this gives two live
        // pending-return examples without consuming a manual-assignment agent.
        'three_failures_paid_return_pending' => 1,
        'three_failures_paid_refund_ready' => 2,
        'three_failures_paid_refunded' => 2,
    ];

    public function run(): void
    {
        DemoAccounts::guard();
        foreach (['orders', 'order_items', 'payments', 'delivery_assignments', 'delivery_attempts', 'delivery_fees', 'products', 'order_status_histories', 'notifications'] as $table) {
            if (! Schema::hasTable($table)) {
                throw new RuntimeException("Run the approved migrations before OrderWorkflowSeeder: {$table} is missing.");
            }
        }

        $customers = $this->demoUsers(User::ROLE_CUSTOMER, 250)
            ->filter(fn (User $user) => $user->isActive() && $user->email_verified_at && $user->address && in_array($user->township, self::TOWNSHIPS, true))->values();
        $farmerCohort = collect(range(1, 16))->map(fn (int $number) => [
            'number' => $number,
            'user' => DemoAccounts::find(User::ROLE_FARMER, $number),
        ]);
        $ineligibleFarmers = $farmerCohort->filter(fn (array $entry) => ! $entry['user']?->canSell()
            || ! $entry['user']->farmerProfile || ! $entry['user']->address || ! $entry['user']->township);
        if ($ineligibleFarmers->isNotEmpty()) {
            throw new RuntimeException('Approved demo farmers are not eligible to sell: numbers '.$ineligibleFarmers->pluck('number')->implode(', '));
        }
        $farmers = $farmerCohort->pluck('user')->values();
        $products = Product::query()->purchasable()->whereIn('farmer_id', $farmers->pluck('id'))
            ->where('slug', 'like', '%-demo-farmer-%')->orderBy('id')->get()
            ->filter(fn (Product $product) => str_ends_with($product->slug, '-demo-farmer-'.$product->farmer_id))
            ->groupBy('farmer_id');
        $missingProducts = $farmers->filter(fn (User $user) => ($products[$user->id] ?? collect())->count() < 3)->pluck('id');
        if ($missingProducts->isNotEmpty()) {
            throw new RuntimeException('Approved demo farmers need at least three purchasable demo products. Farmer IDs: '.$missingProducts->implode(', '));
        }
        $availableAgentEmails = array_map(
            fn (int $number) => DemoAccounts::email(User::ROLE_DELIVERY_AGENT, $number),
            DeliveryAgentSeeder::AVAILABLE_AGENT_NUMBERS
        );
        // Three additional active demo agents carry the new unresolved failures.
        // The six agents reserved for manual assignment remain untouched and free.
        $recoveryAgentIds = [];
        foreach ([11, 13, 14] as $number) {
            $agent = DemoAccounts::find(User::ROLE_DELIVERY_AGENT, $number);
            if (! $agent?->isActive()) throw new RuntimeException("Demo delivery agent {$number} must be active for recovery scenarios.");
            $recoveryAgentIds[] = $agent->id;
        }
        $agents = $this->demoUsers(User::ROLE_DELIVERY_AGENT, 15)
            ->filter(fn (User $user) => $user->isActive() && ($user->is_online || in_array($user->id, $recoveryAgentIds, true))
                && ! in_array($user->email, $availableAgentEmails, true))->values();
        $admin = User::query()->where('email', DemoAccounts::email(User::ROLE_ADMIN, 1))
            ->where('role', User::ROLE_ADMIN)->first();
        $fee = DeliveryFee::query()->find(1)?->amount_mmk;
        if ($customers->isEmpty() || $farmers->isEmpty() || $agents->count() < 8 || ! $admin?->isActive() || $fee === null) {
            throw new RuntimeException('Eligible demo customers, farmers, eight online workflow agents, Admin, and delivery fee are required.');
        }

        $plan = [];
        foreach (self::SCENARIOS as $scenario => $count) {
            array_push($plan, ...array_fill(0, $count, $scenario));
        }
        if (count($plan) !== self::ORIGINAL_ORDER_COUNT) throw new RuntimeException('The original order workflow plan must contain 360 orders.');
        foreach (self::RECOVERY_SCENARIOS as $scenario => $count) {
            array_push($plan, ...array_fill(0, $count, $scenario));
        }

        // Allocate completed scenarios in a round robin over the actual eligible farmer IDs.
        // The old arithmetic mapping skipped two of sixteen farmer indexes entirely.
        $farmerIndexByOrder = [];
        $recentByFarmer = [];
        $completedCount = 0;
        foreach (range(0, count($plan) - 1) as $index) {
            $candidateScenario = $this->scenarioAt($plan, $index);
            $completed = in_array($candidateScenario, ['delivered', 'delivered_retry', 'delivered_reassigned'], true)
                || str_ends_with($candidateScenario, '_delivered');
            $farmerIndex = $completed ? $completedCount++ % $farmers->count() : $index % $farmers->count();
            $farmerIndexByOrder[$index] = $farmerIndex;
            if ($completed) $recentByFarmer[$farmers[$farmerIndex]->id] ??= $index;
        }
        if (count($recentByFarmer) !== $farmers->count()) {
            throw new RuntimeException('Every eligible demo farmer needs a completed order in the workflow plan.');
        }
        $recentIndices = array_fill_keys(array_values($recentByFarmer), true);

        $indices = range(0, count($plan) - 1);
        $priority = fn (int $index) => match ($this->scenarioAt($plan, $index)) {
            'offer_pending' => 2,
            'assigned', 'picked_up', 'in_transit', 'failed_in_transit',
            'three_failures_paid_return_pending', 'three_failures_paid_refund_ready' => 1,
            default => 0,
        };
        usort($indices, fn (int $a, int $b) => ($priority($a) <=> $priority($b)) ?: ($a <=> $b));
        DB::transaction(function () use ($indices, $plan, $customers, $farmers, $farmerIndexByOrder, $products, $agents, $admin, $fee, $recentIndices, $recoveryAgentIds): void {
            foreach ($recoveryAgentIds as $agentId) {
                $agent = User::query()->whereKey($agentId)->lockForUpdate()->firstOrFail();
                if (! $agent->isActive()) throw new RuntimeException("Recovery demo agent {$agentId} is no longer active.");
                if (! $agent->is_online) $agent->forceFill(['is_online' => true])->saveQuietly();
            }
            foreach ($indices as $i) {
                // A coprime stride distributes statuses throughout the historical series.
                $scenario = $this->scenarioAt($plan, $i);
                $token = $this->token($i);
                if (Order::query()->where('checkout_token', $token)->exists()) continue;
                $this->createOrder($i, $scenario, $token, $customers, $farmers[$farmerIndexByOrder[$i]], $products, $agents, $admin, (string) $fee, isset($recentIndices[$i]));
            }

            $this->validateDemoOrders($farmers->pluck('id')->all());
        }, 3);
        $this->seedNotifications();
    }

    private function scenarioAt(array $plan, int $index): string
    {
        return $index < self::ORIGINAL_ORDER_COUNT
            ? $plan[($index * 73) % self::ORIGINAL_ORDER_COUNT]
            : $plan[$index];
    }

    private function createOrder(int $i, string $scenario, string $token, $customers, User $farmer, $products, $agents, User $admin, string $fee, bool $forceRecent): void
    {
        DB::transaction(function () use ($i, $scenario, $token, $customers, $farmer, $products, $agents, $admin, $fee, $forceRecent): void {
            if (Order::query()->where('checkout_token', $token)->exists()) return;

            $customer = $customers[($i * 37 + intdiv($i, 9)) % $customers->count()];
            $candidates = $products[$farmer->id]->values();
            $candidateCount = $candidates->count();
            $lockedProducts = Product::query()->purchasable()->whereIn('id', $candidates->pluck('id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $reservations = DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('order_items.product_id', $lockedProducts->keys())
                ->where('orders.status', 'PENDING')->groupBy('order_items.product_id')
                ->selectRaw('order_items.product_id, SUM(order_items.quantity_kg) AS reserved')
                ->pluck('reserved', 'product_id');
            $availableQuarters = [];
            foreach ($lockedProducts as $product) {
                $available = bcsub((string) $product->stock_kg, (string) ($reservations[$product->id] ?? '0'), 2);
                if (bccomp($available, '0', 2) < 0) {
                    throw new RuntimeException("Demo product {$product->id} is already over-reserved.");
                }
                $availableQuarters[$product->id] = (int) bcdiv($available, '0.25', 0);
            }

            $chosen = [];
            $target = 1 + ($i * 7) % 3;
            foreach (range(0, $target - 1) as $j) {
                $desiredQuarters = 1 + ($i + $j * 5) % 8;
                $start = ($i * 11 + $j * 13) % $candidateCount;
                // Prefer normal stock, then a full quantity, then an available 0.25 kg step.
                // This keeps low-stock examples while using other crops when one is reserved.
                foreach ([0, 1, 2] as $pass) {
                    for ($offset = 0; $offset < $candidateCount; $offset++) {
                        $candidate = $candidates[($start + $offset) % $candidateCount];
                        $product = $lockedProducts->get($candidate->id);
                        if (! $product || isset($chosen[$product->id])) continue;
                        $freeQuarters = $availableQuarters[$product->id];
                        if ($freeQuarters < 1 || ($pass < 2 && $freeQuarters < $desiredQuarters)
                            || ($pass === 0 && $freeQuarters - $desiredQuarters < 40)) continue;
                        $quarters = min($desiredQuarters, $freeQuarters);
                        $quantity = sprintf('%d.%02d', intdiv($quarters, 4), ($quarters % 4) * 25);
                        $chosen[$product->id] = [$quantity, $product];
                        break 2;
                    }
                }
            }
            ksort($chosen);
            $items = [];
            $subtotal = 0;
            foreach ($chosen as [$quantity, $product]) {
                $line = (int) bcadd(bcmul((string) $product->price_mmk_per_kg, $quantity, 2), '0.50', 0);
                $items[] = [$product, $quantity, $line];
                $subtotal += $line;
            }
            if (! $items) throw new RuntimeException("Insufficient unreserved stock across farmer {$farmer->id}'s demo products for order {$i}.");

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
                'delivered_retry' => 175, 'delivered_reassigned' => 295,
                'cancelled_after_return' => 220, 'failed_in_transit' => 120,
            ];
            if (isset(self::RECOVERY_SCENARIOS[$scenario])) $minimumMinutes[$scenario] = 400;
            $availableMinutes = max(0, $eligibleSince->diffInMinutes($clock, false));
            if ($availableMinutes < $minimumMinutes[$scenario]) {
                if (isset(self::RECOVERY_SCENARIOS[$scenario])) {
                    throw new RuntimeException("Demo recovery order {$i} lacks enough eligible history for three delivery attempts.");
                }
                $scenario = $availableMinutes >= 57 ? 'ready' : ($availableMinutes >= 12 ? 'packing' : 'pending');
            }
            $expandedRecovery = isset(self::RECOVERY_SCENARIOS[$scenario]);
            $live = in_array($scenario, ['offer_pending', 'assigned', 'picked_up', 'in_transit', 'failed_in_transit',
                'three_failures_paid_return_pending', 'three_failures_paid_refund_ready'], true);
            $latestPlaced = $clock->copy()->subMinutes($minimumMinutes[$scenario]);
            $desiredPlaced = match (true) {
                $live => $latestPlaced->copy(),
                $forceRecent => $clock->copy()->subDays(1 + $i % 6)->subHours(2 + $i % 12),
                $scenario === 'pending' => $clock->copy()->subHours(1 + ($i * 7) % 72),
                $scenario === 'packing' => $clock->copy()->subHours(2 + ($i * 11) % 120),
                $scenario === 'ready' => $clock->copy()->subHours(3 + ($i * 13) % 168),
                default => $clock->copy()->subDays(1 + ($i * 47) % 365)->subHours(($i * 11) % 20)->subMinutes(($i * 13) % 60),
            };
            $placed = $desiredPlaced->lessThan($eligibleSince) ? $eligibleSince->copy() : $desiredPlaced;
            if ($placed->greaterThan($latestPlaced)) $placed = $latestPlaced;
            $accepted = $placed->copy()->addMinutes(12);
            $ready = $accepted->copy()->addMinutes(45);
            $offerTime = $scenario === 'offer_pending' ? $clock->copy()->subMinute() : $ready->copy()->addMinutes(18);
            $deliveryTime = $offerTime->copy()->addMinutes($expandedRecovery ? 225 : ($scenario === 'delivered_reassigned' ? 220 : 100));
            $method = $expandedRecovery
                ? (str_contains($scenario, '_paid_') || str_ends_with($scenario, '_refunded') || ($i % 2 === 1 && str_ends_with($scenario, '_delivered')) ? 'MOCK_ONLINE' : 'COD')
                : (in_array($scenario, ['mock_failed', 'refunded', 'cancelled_after_return'], true) || $i % 3 === 0 ? 'MOCK_ONLINE' : 'COD');
            $deducted = ! in_array($scenario, ['pending', 'rejected', 'cancelled', 'mock_failed'], true);

            $status = match ($scenario) {
                'pending' => 'PENDING', 'packing' => 'PACKING',
                'ready', 'offer_rejected', 'offer_expired', 'offer_pending' => 'READY_FOR_PICKUP',
                'assigned' => 'ASSIGNED', 'picked_up' => 'PICKED_UP', 'in_transit' => 'IN_TRANSIT',
                'delivered', 'delivered_retry', 'delivered_reassigned',
                'one_failure_same_agent_delivered', 'one_failure_other_agent_delivered',
                'two_failures_same_agent_delivered', 'two_failures_other_agent_delivered' => 'DELIVERED',
                'rejected' => 'REJECTED',
                'failed_in_transit', 'three_failures_paid_return_pending', 'three_failures_paid_refund_ready' => 'DELIVERY_FAILED',
                default => 'CANCELLED',
            };
            $paymentStatus = match ($scenario) {
                'rejected', 'cancelled' => 'CANCELLED',
                'mock_failed' => 'FAILED', 'refunded', 'cancelled_after_return', 'three_failures_paid_refunded' => 'REFUNDED',
                'three_failures_cod_finalized' => 'CANCELLED',
                'delivered', 'delivered_retry', 'delivered_reassigned',
                'one_failure_same_agent_delivered', 'one_failure_other_agent_delivered',
                'two_failures_same_agent_delivered', 'two_failures_other_agent_delivered',
                'three_failures_paid_return_pending', 'three_failures_paid_refund_ready' => 'PAID',
                default => $method === 'MOCK_ONLINE' ? 'PAID' : 'PENDING',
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
                'delivered', 'delivered_retry', 'delivered_reassigned' => $deliveryTime,
                'cancelled_after_return' => $offerTime->copy()->addMinutes(145),
                'failed_in_transit' => $offerTime->copy()->addMinutes(45),
                'three_failures_paid_return_pending', 'three_failures_paid_refund_ready' => $offerTime->copy()->addMinutes(185),
                'three_failures_cod_finalized', 'three_failures_paid_refunded' => $offerTime->copy()->addMinutes(220),
                'one_failure_same_agent_delivered', 'one_failure_other_agent_delivered',
                'two_failures_same_agent_delivered', 'two_failures_other_agent_delivered' => $deliveryTime,
                default => $accepted->copy()->addMinutes(40),
            };
            $order = Order::query()->create([
                'customer_id' => $customer->id, 'farmer_id' => $farmer->id, 'checkout_token' => $token,
                'status' => $status, 'payment_method' => $method, 'subtotal_mmk' => $subtotal,
                'delivery_fee_mmk' => $fee, 'total_mmk' => bcadd((string) $subtotal, $fee, 0),
                'customer_name' => $customer->full_name, 'customer_phone' => $customer->phone,
                'delivery_address' => $customer->address, 'delivery_township' => $customer->township,
                'farmer_name' => $farmer->full_name, 'farmer_phone' => $farmer->phone,
                'pickup_address' => $farmer->address,
                'pickup_township' => $farmer->township,
            ]);
            $order->forceFill([
                'cancellation_reason' => match ($scenario) {
                    'refunded' => 'Admin cancelled before delivery.',
                    'cancelled' => 'Customer cancelled before farmer acceptance.',
                    'mock_failed' => 'Mock online payment failed during farmer acceptance.',
                    'cancelled_after_return' => 'Admin cancelled after the farmer confirmed the returned goods.',
                    'three_failures_cod_finalized' => 'Admin finalized the failed COD delivery after three unsuccessful attempts and confirmed return.',
                    'three_failures_paid_refunded' => 'Admin cancelled and issued a full simulated refund after three failed attempts and confirmed return.',
                    default => null,
                },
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

            if ($expandedRecovery) {
                $this->seedExpandedRecovery($order, $scenario, $i, $agents, $admin, $farmer,
                    $customer, $placed, $accepted, $ready, $offerTime, $deliveryTime, $changed);
                return;
            }

            if (in_array($scenario, ['offer_pending', 'assigned', 'picked_up', 'in_transit', 'delivered', 'offer_rejected', 'offer_expired'], true)) {
                $active = $live;
                $agent = $active
                    ? $agents->first(fn (User $user) => ! DeliveryAssignment::query()->where('agent_id', $user->id)->whereIn('status', ['PENDING', 'ACCEPTED'])->exists())
                    : $agents[$i % $agents->count()];
                if (! $agent) throw new RuntimeException('Five free online demo agents are required for active demo tasks.');
                $assignmentStatus = match ($scenario) {
                    'offer_pending' => 'PENDING', 'offer_rejected' => 'REJECTED',
                    'offer_expired' => 'EXPIRED', 'delivered' => 'COMPLETED', default => 'ACCEPTED',
                };
                $ended = match ($assignmentStatus) {
                    'REJECTED', 'EXPIRED' => $offerTime->copy()->addMinutes(5),
                    'COMPLETED' => $deliveryTime,
                    default => null,
                };
                $assignment = DeliveryAssignment::withoutEvents(fn () => $order->deliveryAssignments()->create([
                    'agent_id' => $agent->id, 'offered_by_admin_id' => $admin->id,
                    'status' => $assignmentStatus, 'offered_at' => $offerTime,
                    'expires_at' => $offerTime->copy()->addMinutes(5),
                    'accepted_at' => in_array($assignmentStatus, ['ACCEPTED', 'COMPLETED'], true) ? $offerTime->copy()->addMinutes(2) : null,
                    'ended_at' => $ended,
                    'reason' => $assignmentStatus === 'REJECTED' ? 'Agent could not take this route.' : null,
                ]));
                $assignment->forceFill(['created_at' => $offerTime, 'updated_at' => $ended ?? $changed])->saveQuietly();
            }

            $recovery = in_array($scenario, ['delivered_retry', 'delivered_reassigned', 'cancelled_after_return', 'failed_in_transit'], true);
            if ($recovery) {
                $agent = $scenario === 'failed_in_transit'
                    ? $agents->first(fn (User $user) => ! DeliveryAssignment::query()->where('agent_id', $user->id)->whereIn('status', ['PENDING', 'ACCEPTED'])->exists())
                    : $agents[$i % $agents->count()];
                if (! $agent) throw new RuntimeException('No free online demo agent is available for the failed delivery.');
                $failedAt = $offerTime->copy()->addMinutes(45);
                $returnedAt = $offerTime->copy()->addMinutes(65);
                $resolvedAt = match ($scenario) {
                    'delivered_retry' => $offerTime->copy()->addMinutes(55),
                    'delivered_reassigned' => $offerTime->copy()->addMinutes(75),
                    'cancelled_after_return' => $changed,
                    default => null,
                };
                $firstEnded = in_array($scenario, ['delivered_reassigned', 'cancelled_after_return'], true) ? $resolvedAt
                    : ($scenario === 'delivered_retry' ? $deliveryTime : null);
                $firstAssignment = DeliveryAssignment::withoutEvents(fn () => $order->deliveryAssignments()->create([
                    'agent_id' => $agent->id, 'offered_by_admin_id' => $admin->id,
                    'status' => $scenario === 'delivered_reassigned' || $scenario === 'cancelled_after_return' ? 'FAILED' : ($scenario === 'delivered_retry' ? 'COMPLETED' : 'ACCEPTED'),
                    'offered_at' => $offerTime, 'expires_at' => $offerTime->copy()->addMinutes(5),
                    'accepted_at' => $offerTime->copy()->addMinutes(2), 'ended_at' => $firstEnded,
                    'reason' => in_array($scenario, ['delivered_reassigned', 'cancelled_after_return'], true) ? 'Customer could not receive the crops on this attempt.' : null,
                ]));
                $firstAssignment->forceFill(['created_at' => $offerTime, 'updated_at' => $firstEnded ?? $failedAt])->saveQuietly();
                $attempt = $order->deliveryAttempts()->create([
                    'delivery_assignment_id' => $firstAssignment->id,
                    'failed_by' => $agent->id, 'from_status' => 'IN_TRANSIT',
                    'reason' => 'Customer could not receive the crops on this attempt.',
                    'failed_at' => $failedAt,
                    'return_confirmed_by' => in_array($scenario, ['delivered_reassigned', 'cancelled_after_return'], true) ? $farmer->id : null,
                    'return_confirmed_at' => in_array($scenario, ['delivered_reassigned', 'cancelled_after_return'], true) ? $returnedAt : null,
                    'resolved_by' => $resolvedAt ? $admin->id : null,
                    'resolution' => match ($scenario) {
                        'delivered_retry' => 'RETRY', 'delivered_reassigned' => 'REASSIGN',
                        'cancelled_after_return' => 'CANCEL', default => null,
                    },
                    'resolved_at' => $resolvedAt,
                ]);
                $attempt->forceFill(['created_at' => $failedAt, 'updated_at' => $resolvedAt ?? $failedAt])->saveQuietly();
                if ($scenario === 'delivered_reassigned') {
                    $nextAgent = $agents[($i + 1) % $agents->count()];
                    $secondAssignment = DeliveryAssignment::withoutEvents(fn () => $order->deliveryAssignments()->create([
                        'agent_id' => $nextAgent->id, 'offered_by_admin_id' => $admin->id,
                        'status' => 'COMPLETED', 'offered_at' => $resolvedAt,
                        'expires_at' => $resolvedAt->copy()->addMinutes(5),
                        'accepted_at' => $resolvedAt->copy()->addMinutes(2),
                        'ended_at' => $deliveryTime,
                    ]));
                    $secondAssignment->forceFill(['created_at' => $resolvedAt, 'updated_at' => $deliveryTime])->saveQuietly();
                }
            }

            // New demo orders have a complete synthetic, chronological workflow.
            // Existing orders are skipped above; their missing dates are never reconstructed.
            $events = [['PENDING', $placed, $customer->id]];
            if ($deducted) {
                $events[] = ['CONFIRMED', $accepted, $farmer->id];
                $events[] = ['PACKING', $accepted, null];
                if ($recovery || in_array($status, ['READY_FOR_PICKUP', 'ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                    $events[] = ['READY_FOR_PICKUP', $ready, $farmer->id];
                }
                if ($recovery || in_array($status, ['ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                    $events[] = ['ASSIGNED', $offerTime->copy()->addMinutes(2), $agent->id];
                }
                if ($recovery || in_array($status, ['PICKED_UP', 'IN_TRANSIT', 'DELIVERED'], true)) {
                    $events[] = ['PICKED_UP', $offerTime->copy()->addMinutes(25), $agent->id];
                }
                if ($recovery || in_array($status, ['IN_TRANSIT', 'DELIVERED'], true)) {
                    $events[] = ['IN_TRANSIT', $offerTime->copy()->addMinutes(32), $agent->id];
                }
                if ($recovery) {
                    $events[] = ['DELIVERY_FAILED', $failedAt, $agent->id];
                    if ($scenario === 'delivered_retry') {
                        $events[] = ['IN_TRANSIT', $resolvedAt, $admin->id];
                    } elseif ($scenario === 'delivered_reassigned') {
                        $events[] = ['READY_FOR_PICKUP', $resolvedAt, $admin->id];
                        $events[] = ['ASSIGNED', $resolvedAt->copy()->addMinutes(2), $nextAgent->id];
                        $events[] = ['PICKED_UP', $resolvedAt->copy()->addMinutes(25), $nextAgent->id];
                        $events[] = ['IN_TRANSIT', $resolvedAt->copy()->addMinutes(35), $nextAgent->id];
                    }
                }
                if ($status === 'DELIVERED') $events[] = ['DELIVERED', $deliveryTime, $scenario === 'delivered_reassigned' ? $nextAgent->id : $agent->id];
            }
            if (in_array($status, ['REJECTED', 'CANCELLED'], true)) {
                $actor = match ($scenario) {
                    'rejected' => $farmer->id, 'cancelled' => $customer->id,
                    'refunded', 'cancelled_after_return' => $admin->id, default => null,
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

    private function seedExpandedRecovery(Order $order, string $scenario, int $index, $agents, User $admin,
        User $farmer, User $customer, Carbon $placed, Carbon $accepted, Carbon $ready,
        Carbon $firstOffer, Carbon $deliveredAt, Carbon $changed): void
    {
        $failures = str_starts_with($scenario, 'one_') ? 1 : (str_starts_with($scenario, 'two_') ? 2 : 3);
        $sameAgent = str_contains($scenario, '_same_agent_');
        $completed = str_ends_with($scenario, '_delivered');
        $finalized = in_array($scenario, ['three_failures_cod_finalized', 'three_failures_paid_refunded'], true);
        $returnPending = $scenario === 'three_failures_paid_return_pending';
        $events = [
            ['PENDING', $placed, $customer->id],
            ['CONFIRMED', $accepted, $farmer->id],
            ['PACKING', $accepted, null],
            ['READY_FOR_PICKUP', $ready, $farmer->id],
        ];
        $offerAt = $firstOffer->copy();
        $previousAgentId = null;
        $assignment = null;
        $failureReasons = [
            'Customer was unavailable to receive the agricultural products.',
            'The agreed customer handover could not be completed.',
            'A further delivery handover could not be completed with the customer.',
        ];

        for ($failure = 1; $failure <= $failures + ($completed && ! $sameAgent ? 1 : 0); $failure++) {
            $finalDelivery = $completed && ! $sameAgent && $failure === $failures + 1;
            $reason = $failureReasons[min($failure - 1, count($failureReasons) - 1)];
            if (! $sameAgent || ! $assignment) {
                $lastFailureAssignment = ! $completed && $failure === $failures;
                $live = $lastFailureAssignment && ! $finalized;
                $agent = $live
                    ? $agents->first(fn (User $candidate) => $candidate->id !== $previousAgentId
                        && ! DeliveryAssignment::query()->where('agent_id', $candidate->id)->whereIn('status', ['PENDING', 'ACCEPTED'])->exists())
                    : $agents[($index + $failure - 1) % $agents->count()];
                if (! $agent) throw new RuntimeException("No eligible demo agent is available for recovery order {$index}.");
                if ($agent->id === $previousAgentId) {
                    $agent = $agents->first(fn (User $candidate) => $candidate->id !== $previousAgentId);
                    if (! $agent) throw new RuntimeException("No different demo agent is available for recovery order {$index}.");
                }
                $previousAgentId = $agent->id;

                $failedAt = $offerAt->copy()->addMinutes(45);
                $resolvedAt = $failedAt->copy()->addMinutes(25);
                $assignmentStatus = ($finalDelivery || ($sameAgent && $completed)) ? 'COMPLETED'
                    : ($live ? 'ACCEPTED' : 'FAILED');
                $endedAt = match ($assignmentStatus) {
                    'COMPLETED' => $deliveredAt,
                    'FAILED' => $lastFailureAssignment ? $changed : $resolvedAt,
                    default => null,
                };
                $assignment = DeliveryAssignment::withoutEvents(fn () => $order->deliveryAssignments()->create([
                    'agent_id' => $agent->id, 'offered_by_admin_id' => $admin->id,
                    'status' => $assignmentStatus, 'offered_at' => $offerAt,
                    'expires_at' => $offerAt->copy()->addMinutes(5),
                    'accepted_at' => $offerAt->copy()->addMinutes(2), 'ended_at' => $endedAt,
                    'reason' => $assignmentStatus === 'FAILED' ? $reason : null,
                ]));
                $assignment->forceFill(['created_at' => $offerAt, 'updated_at' => $endedAt ?? $changed])->saveQuietly();
                $events[] = ['ASSIGNED', $offerAt->copy()->addMinutes(2), $agent->id];
                $events[] = ['PICKED_UP', $offerAt->copy()->addMinutes(25), $agent->id];
                $events[] = ['IN_TRANSIT', $offerAt->copy()->addMinutes(32), $agent->id];
            }

            if ($finalDelivery) break;
            $failedAt = $sameAgent && $failure > 1
                ? $offerAt->copy()->addMinutes(45 + ($failure - 1) * 50)
                : $offerAt->copy()->addMinutes(45);
            $events[] = ['DELIVERY_FAILED', $failedAt, $assignment->agent_id];
            $willReassign = ! $sameAgent && ($failure < $failures || $completed);
            $returnAt = $willReassign || ($failure === $failures && ! $returnPending && ! $completed)
                ? $failedAt->copy()->addMinutes(15) : null;
            $resolvedAt = $failure < $failures || $completed
                ? $failedAt->copy()->addMinutes($sameAgent ? 10 : 25)
                : ($finalized ? $changed : null);
            $resolution = $failure < $failures || $completed ? ($sameAgent ? 'RETRY' : 'REASSIGN')
                : ($finalized ? 'CANCEL' : null);
            $attempt = $order->deliveryAttempts()->create([
                'delivery_assignment_id' => $assignment->id, 'failed_by' => $assignment->agent_id,
                'from_status' => 'IN_TRANSIT', 'reason' => $reason, 'failed_at' => $failedAt,
                'return_confirmed_by' => $returnAt ? $farmer->id : null,
                'return_confirmed_at' => $returnAt,
                'resolved_by' => $resolvedAt ? $admin->id : null,
                'resolution' => $resolution, 'resolved_at' => $resolvedAt,
            ]);
            $attempt->forceFill(['created_at' => $failedAt, 'updated_at' => $resolvedAt ?? $returnAt ?? $failedAt])->saveQuietly();

            if ($resolution === 'RETRY') {
                $events[] = ['IN_TRANSIT', $resolvedAt, $admin->id];
            } elseif ($resolution === 'REASSIGN') {
                $events[] = ['READY_FOR_PICKUP', $resolvedAt, $admin->id];
                $offerAt = $resolvedAt->copy();
                $assignment = null;
            }
        }

        if ($completed) $events[] = ['DELIVERED', $deliveredAt, $assignment->agent_id];
        if ($finalized) $events[] = ['CANCELLED', $changed, $admin->id];
        $previous = null;
        $previousAt = null;
        foreach ($events as [$status, $at, $actor]) {
            if ($at->lt($placed) || $at->isFuture() || ($previousAt && $at->lt($previousAt))) {
                throw new RuntimeException("Invalid delivery recovery chronology for demo order {$index}.");
            }
            $order->statusHistories()->create([
                'from_status' => $previous, 'to_status' => $status,
                'changed_by' => $actor, 'created_at' => $at,
            ]);
            $previous = $status;
            $previousAt = $at;
        }
        if ($previous !== $order->status) throw new RuntimeException("Incomplete delivery recovery history for demo order {$index}.");
    }

    private function validateDemoOrders(array $farmerIds): void
    {
        $orderCount = self::ORIGINAL_ORDER_COUNT + array_sum(self::RECOVERY_SCENARIOS);
        $tokens = array_map(fn (int $i) => $this->token($i), range(0, $orderCount - 1));
        $orders = Order::query()->whereIn('checkout_token', $tokens)
            ->with(['customer', 'farmer', 'items.product', 'payment', 'deliveryAssignments.agent', 'deliveryAttempts', 'statusHistories'])->get();
        if ($orders->count() !== $orderCount) throw new RuntimeException('Demo order count is incomplete.');
        $completedFarmerIds = $orders->filter(fn (Order $order) => $order->status === 'DELIVERED'
            && $order->payment?->status === 'PAID'
            && $order->deliveryAssignments->contains('status', 'COMPLETED')
            && $order->statusHistories->contains('to_status', 'DELIVERED')
            && $order->items->isNotEmpty())->pluck('farmer_id')->unique()->all();
        $missingCompletedFarmerIds = array_values(array_diff($farmerIds, $completedFarmerIds));
        if ($missingCompletedFarmerIds) {
            throw new RuntimeException('Approved demo farmers lack completed, paid and delivered sales: IDs '.implode(', ', $missingCompletedFarmerIds));
        }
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
            $expectedStockDeduction = $order->statusHistories->contains('to_status', 'CONFIRMED');
            if (($order->stock_deducted_at !== null) !== $expectedStockDeduction) {
                throw new RuntimeException("Demo order {$order->id} has inconsistent stock deduction state.");
            }
            foreach ($order->deliveryAttempts as $attempt) {
                if ($attempt->order_id !== $order->id
                    || ! $order->deliveryAssignments->contains('id', $attempt->delivery_assignment_id)
                    || $attempt->failed_at->lessThan($order->created_at)
                    || ($attempt->return_confirmed_at && $attempt->return_confirmed_at->lessThan($attempt->failed_at))
                    || ($attempt->resolved_at && $attempt->resolved_at->lessThan($attempt->failed_at))
                    || ($attempt->resolution === 'CANCEL' && ($order->status !== 'CANCELLED' || ! $attempt->return_confirmed_at))) {
                    throw new RuntimeException("Demo order {$order->id} has an invalid delivery attempt.");
                }
            }
        }

        $byToken = $orders->keyBy('checkout_token');
        $index = self::ORIGINAL_ORDER_COUNT;
        foreach (self::RECOVERY_SCENARIOS as $scenario => $count) {
            for ($sample = 0; $sample < $count; $sample++, $index++) {
                $order = $byToken->get($this->token($index));
                $failures = str_starts_with($scenario, 'one_') ? 1 : (str_starts_with($scenario, 'two_') ? 2 : 3);
                $completed = str_ends_with($scenario, '_delivered');
                $sameAgent = str_contains($scenario, '_same_agent_');
                $finalized = in_array($scenario, ['three_failures_cod_finalized', 'three_failures_paid_refunded'], true);
                $expectedStatus = $completed ? 'DELIVERED' : ($finalized ? 'CANCELLED' : 'DELIVERY_FAILED');
                $expectedPayment = $scenario === 'three_failures_paid_refunded' ? 'REFUNDED'
                    : ($scenario === 'three_failures_cod_finalized' ? 'CANCELLED' : 'PAID');
                $expectedMethod = (str_contains($scenario, '_paid_') || str_ends_with($scenario, '_refunded')
                    || ($completed && $index % 2 === 1)) ? 'MOCK_ONLINE' : 'COD';
                if (! $order) throw new RuntimeException("Demo recovery order index {$index} is missing.");
                $attempts = $order->deliveryAttempts->sortBy('failed_at')->values();
                $assignments = $order->deliveryAssignments->sortBy('offered_at')->values();
                if ($order->status !== $expectedStatus || $order->payment?->status !== $expectedPayment
                    || $order->payment_method !== $expectedMethod || $order->payment?->method !== $expectedMethod
                    || ($expectedMethod === 'MOCK_ONLINE' && (! $order->payment?->paid_at || ! $order->payment?->reference))
                    || $attempts->count() !== $failures
                    || $assignments->count() !== ($sameAgent ? 1 : ($completed ? $failures + 1 : $failures))
                    || $assignments->contains('status', 'REJECTED')
                    || $order->statusHistories->filter(fn ($event) => $event->to_status === 'DELIVERY_FAILED')->count() !== $failures
                    || $attempts->take($failures - 1)->contains(fn ($attempt) => $attempt->resolution !== ($sameAgent ? 'RETRY' : 'REASSIGN'))
                    || $attempts->contains(fn ($attempt) => $attempt->resolution === 'REASSIGN' && ! $attempt->return_confirmed_at)
                    || ($completed && $attempts->last()?->resolution !== ($sameAgent ? 'RETRY' : 'REASSIGN'))
                    || ($finalized && ($attempts->last()?->resolution !== 'CANCEL' || ! $attempts->last()?->return_confirmed_at))
                    || ($scenario === 'three_failures_paid_return_pending' && ($attempts->last()?->return_confirmed_at || $attempts->last()?->resolved_at))
                    || ($scenario === 'three_failures_paid_refund_ready' && (! $attempts->last()?->return_confirmed_at || $attempts->last()?->resolved_at))
                    || (! $completed && ! $finalized && ($assignments->last()?->status !== 'ACCEPTED' || $assignments->last()?->ended_at))
                    || ($scenario === 'three_failures_paid_refunded' && ! $order->payment?->refunded_at)
                    || ($scenario === 'three_failures_cod_finalized' && ($order->payment?->paid_at || $order->payment?->refunded_at))) {
                    throw new RuntimeException("Demo recovery scenario {$scenario} is inconsistent at order index {$index}.");
                }
            }
        }
        if ($orders->filter(fn (Order $order) => $order->status === 'DELIVERY_FAILED'
            && $order->deliveryAttempts->contains(fn ($attempt) => ! $attempt->resolved_at && ! $attempt->return_confirmed_at))->count() < 2) {
            throw new RuntimeException('Demo workflow needs two deliveries awaiting farmer return confirmation.');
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
            $this->command->info('Order workflow demo: '.$orders->count().' orders, '.$orders->sum(fn ($order) => $order->items->count()).' items, '.$orders->count().' payments, '.$orders->sum(fn ($order) => $order->deliveryAssignments->count()).' assignments, '.$orders->sum(fn ($order) => $order->deliveryAttempts->count()).' delivery attempts.');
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

    private function seedNotifications(): void
    {
        $orderCount = self::ORIGINAL_ORDER_COUNT + array_sum(self::RECOVERY_SCENARIOS);
        $tokens = array_map(fn (int $i) => $this->token($i), range(0, $orderCount - 1));
        $orders = Order::query()->whereIn('checkout_token', $tokens)
            ->with(['statusHistories', 'payment', 'deliveryAssignments', 'deliveryAttempts'])->get();
        $notifier = app(MarketplaceNotifications::class);
        foreach ($orders as $order) {
            foreach ($order->statusHistories as $history) {
                Carbon::withTestNow($history->created_at, fn () => $notifier->orderStatus($order, $history));
            }
            $payment = $order->payment;
            if ($payment && in_array($payment->status, ['PAID', 'FAILED', 'CANCELLED', 'REFUNDED'], true)) {
                Carbon::withTestNow($payment->refunded_at ?? $payment->paid_at ?? $payment->updated_at,
                    fn () => $notifier->payment($payment));
            }
            foreach ($order->deliveryAssignments as $assignment) {
                if (in_array($assignment->status, ['PENDING', 'ACCEPTED', 'REJECTED', 'EXPIRED'], true)) {
                    Carbon::withTestNow($assignment->ended_at ?? $assignment->accepted_at ?? $assignment->offered_at,
                        fn () => $notifier->assignment($assignment));
                }
            }
            foreach ($order->deliveryAttempts as $attempt) {
                if ($attempt->return_confirmed_at) {
                    Carbon::withTestNow($attempt->return_confirmed_at,
                        fn () => $notifier->deliveryReturnConfirmed($attempt));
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
