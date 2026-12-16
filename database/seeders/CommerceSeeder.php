<?php

namespace Database\Seeders;

use App\Models\{CartItem, DeliveryAssignment, DeliveryFee, Order, Payment, Product, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

class CommerceSeeder extends Seeder
{
    private const COUNT = 360;
    private const STATES = ['PENDING', 'PACKING', 'READY_FOR_PICKUP', 'ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'DELIVERED', 'REJECTED', 'CANCELLED', 'READY_REJECTED_OFFER', 'READY_EXPIRED_OFFER', 'CANCELLED_MOCK_FAILED', 'CANCELLED_REFUNDED'];

    public function run(): void
    {
        DemoAccounts::guard();
        foreach (['orders', 'order_items', 'payments', 'delivery_assignments', 'cart_items', 'delivery_fees'] as $table) {
            if (! Schema::hasTable($table)) throw new RuntimeException("Run approved migrations before CommerceSeeder: {$table} is missing.");
        }
        $supportedTownships = ['Hlaing', 'Kamayut', 'Sanchaung', 'Bahan', 'Yankin', 'Mayangone', 'Insein', 'Tamwe', 'Thingangyun', 'South Okkalapa'];
        $customers = $this->demoUsers(User::ROLE_CUSTOMER, 250)->filter(fn ($u) => $u->email_verified_at && $u->address && in_array($u->township, $supportedTownships, true))->values();
        $farmers = $this->demoUsers(User::ROLE_FARMER, 65)->filter(fn ($u) => $u->canSell() && $u->farmerProfile && $u->farmerProfile->farm_address)->values();
        $agents = $this->demoUsers(User::ROLE_DELIVERY_AGENT, 15)->filter(fn ($u) => $u->isActive())->values();
        $onlineAgents = $agents->filter(fn ($u) => $u->is_online)->values();
        $admin = $this->demoUsers(User::ROLE_ADMIN, 1)->first();
        $fee = DeliveryFee::query()->find(1)?->amount_mmk;
        if ($customers->isEmpty() || $farmers->isEmpty() || $agents->isEmpty() || $onlineAgents->count() < 2 || ! $admin || $fee === null) {
            throw new RuntimeException('Demo customers, eligible farmers, online agents, Admin, and delivery fee are required.');
        }
        $products = Product::query()->purchasable()->whereIn('farmer_id', $farmers->pluck('id'))->orderBy('id')->get()->groupBy('farmer_id');
        $farmers = $farmers->filter(fn ($u) => ($products[$u->id] ?? collect())->count() >= 3)->values();
        if ($farmers->isEmpty()) throw new RuntimeException('Eligible demo farmers need at least three purchasable products.');

        for ($i = 0; $i < self::COUNT; $i++) {
            $token = $this->token($i);
            if (Order::query()->where('checkout_token', $token)->exists()) continue;
            $this->createOrder($i, $token, $customers, $farmers, $products, $agents, $onlineAgents, $admin, (string) $fee);
        }
        $this->seedCarts($customers, $farmers, $products);
    }

    private function createOrder(int $i, string $token, $customers, $farmers, $products, $agents, $onlineAgents, User $admin, string $fee): void
    {
        DB::transaction(function () use ($i, $token, $customers, $farmers, $products, $agents, $onlineAgents, $admin, $fee): void {
            if (Order::query()->where('checkout_token', $token)->exists()) return;
            $customer = $customers[($i * 37 + intdiv($i, 8)) % $customers->count()];
            $farmer = $farmers[($i * 17 + intdiv($i, 11)) % $farmers->count()];
            $choices = $products[$farmer->id]->values();
            $state = self::STATES[$i % count(self::STATES)];
            if ($i >= count(self::STATES) && in_array($state, ['ASSIGNED', 'PICKED_UP', 'IN_TRANSIT'], true)) $state = 'READY_EXPIRED_OFFER';
            $method = $i % 3 === 0 ? 'MOCK_ONLINE' : 'COD';
            if ($state === 'CANCELLED_MOCK_FAILED' || $state === 'CANCELLED_REFUNDED') $method = 'MOCK_ONLINE';
            $placed = now()->subDays(1 + (($i * 47) % 240))->subHours(($i * 7) % 20)->subMinutes(($i * 13) % 60);
            if ($state === 'ASSIGNED' || $state === 'PICKED_UP' || $state === 'IN_TRANSIT') $placed = now()->subHours(2 + $i % 9);
            $deduct = ! in_array($state, ['PENDING', 'REJECTED', 'CANCELLED', 'CANCELLED_MOCK_FAILED'], true);
            $items = [];
            $subtotal = 0;
            $count = 1 + (($i * 7) % 3);
            for ($j = 0; $j < $count; $j++) {
                $candidate = $choices[($i * 11 + $j * 13) % $choices->count()];
                if (isset($items[$candidate->id])) continue;
                $product = Product::query()->whereKey($candidate->id)->lockForUpdate()->firstOrFail();
                $quarters = 1 + (($i + $j * 5) % 8);
                $qty = sprintf('%.2f', $quarters / 4);
                $reserved = (string) DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('order_items.product_id', $product->id)->where('orders.status', 'PENDING')
                    ->selectRaw('COALESCE(SUM(order_items.quantity_kg), 0) AS reserved')->value('reserved');
                if (bccomp(bcsub((string) $product->stock_kg, $reserved, 2), $qty, 2) < 0) continue;
                $line = (int) bcadd(bcmul((string) $product->price_mmk_per_kg, $qty, 2), '0.50', 0);
                $items[$product->id] = [$product, $qty, $line];
                $subtotal += $line;
                if ($deduct) $product->update(['stock_kg' => bcsub((string) $product->stock_kg, $qty, 2)]);
            }
            if (! $items) throw new RuntimeException('Insufficient demo product stock for commerce seeding.');
            $status = match ($state) {
                'READY_REJECTED_OFFER', 'READY_EXPIRED_OFFER' => 'READY_FOR_PICKUP',
                'CANCELLED_MOCK_FAILED', 'CANCELLED_REFUNDED' => 'CANCELLED',
                default => $state,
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
            $order->forceFill(['created_at' => $placed, 'updated_at' => $placed->copy()->addMinutes($state === 'DELIVERED' ? 130 : 20),
                'stock_deducted_at' => $deduct ? $placed->copy()->addMinutes(12) : null,
                'cancellation_reason' => $state === 'CANCELLED_REFUNDED' ? 'Admin cancelled before delivery (synthetic demo).' : null])->save();
            foreach ($items as [$product, $qty, $line]) {
                $orderItem = $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name,
                    'unit_price_mmk_per_kg' => $product->price_mmk_per_kg, 'quantity_kg' => $qty, 'subtotal_mmk' => $line,
                    'created_at' => $placed, 'updated_at' => $placed]);
                $this->date($orderItem, $placed, $placed);
            }
            $paymentStatus = match (true) {
                $state === 'CANCELLED_MOCK_FAILED' => 'FAILED',
                $state === 'CANCELLED_REFUNDED' => 'REFUNDED',
                in_array($state, ['REJECTED', 'CANCELLED'], true) => 'CANCELLED',
                $state === 'PENDING' => 'PENDING',
                $method === 'MOCK_ONLINE' || $state === 'DELIVERED' => 'PAID',
                default => 'PENDING',
            };
            $paid = in_array($paymentStatus, ['PAID', 'REFUNDED'], true);
            $payment = $order->payment()->create(['method' => $method, 'status' => $paymentStatus, 'amount_mmk' => $order->total_mmk,
                'reference' => $paid && $method === 'MOCK_ONLINE' ? 'MOCK-DEMO-'.sprintf('%04d', $i + 1) : null,
                'paid_at' => $paid ? $placed->copy()->addMinutes($method === 'COD' ? 125 : 12) : null,
                'refunded_at' => $paymentStatus === 'REFUNDED' ? $placed->copy()->addMinutes(80) : null,
                'created_at' => $placed, 'updated_at' => $placed->copy()->addMinutes(25)]);
            $this->date($payment, $placed, $placed->copy()->addMinutes(25));
            if ($i === 2 || in_array($state, ['ASSIGNED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED', 'READY_REJECTED_OFFER', 'READY_EXPIRED_OFFER'], true)) {
                $active = $i === 2 || in_array($state, ['ASSIGNED', 'PICKED_UP', 'IN_TRANSIT'], true);
                $agent = $active ? $onlineAgents[$i % $onlineAgents->count()] : $agents[$i % $agents->count()];
                // At most one active offer/task per agent, regardless of how many historical orders exist.
                if ($active && DeliveryAssignment::query()->where('agent_id', $agent->id)->whereIn('status', ['PENDING', 'ACCEPTED'])->exists()) {
                    $agent = $onlineAgents->first(fn ($candidate) => ! DeliveryAssignment::query()->where('agent_id', $candidate->id)->whereIn('status', ['PENDING', 'ACCEPTED'])->exists());
                }
                if (! $agent) throw new RuntimeException('No free online demo delivery agent is available for an active assignment.');
                if ($agent) {
                    $assignmentStatus = match ($state) {
                        'DELIVERED' => 'COMPLETED', 'READY_REJECTED_OFFER' => 'REJECTED', 'READY_EXPIRED_OFFER' => 'EXPIRED', default => 'ACCEPTED',
                    };
                    if ($i === 2) $assignmentStatus = 'PENDING';
                    $offerTime = $i === 2 ? now()->subMinute() : $placed->copy()->addMinutes(35);
                    $assignment = DeliveryAssignment::query()->create(['order_id' => $order->id, 'agent_id' => $agent->id,
                        'offered_by_admin_id' => $admin->id, 'status' => $assignmentStatus,
                        'offered_at' => $offerTime, 'expires_at' => $offerTime->copy()->addMinutes(5),
                        'accepted_at' => in_array($assignmentStatus, ['ACCEPTED', 'COMPLETED'], true) ? $offerTime->copy()->addMinutes(2) : null,
                        'ended_at' => $active || $i === 2 ? null : $offerTime->copy()->addMinutes($state === 'DELIVERED' ? 90 : 5),
                        'reason' => $assignmentStatus === 'REJECTED' ? 'Agent unavailable for this route (synthetic demo).' : null,
                        'created_at' => $offerTime, 'updated_at' => $offerTime->copy()->addMinutes(5)]);
                    $this->date($assignment, $offerTime, $offerTime->copy()->addMinutes($i === 2 ? 0 : 5));
                }
            }
        }, 3);
    }

    private function seedCarts($customers, $farmers, $products): void
    {
        foreach ($customers->take(100) as $index => $customer) {
            if ($index % 7 === 0 || ! $customer->isActive()) continue;
            $farmer = $farmers[($index * 13) % $farmers->count()];
            foreach ($products[$farmer->id]->take(1 + $index % 3) as $product) {
                if (bccomp((string) $product->fresh()->stock_kg, '2.00', 2) < 0) continue;
                CartItem::query()->firstOrCreate(['customer_id' => $customer->id, 'product_id' => $product->id],
                    ['quantity_kg' => sprintf('%.2f', (1 + $index % 8) / 4)]);
            }
        }
    }

    private function demoUsers(string $role, int $count)
    {
        $emails = array_map(fn ($n) => DemoAccounts::email($role, $n), range(1, $count));
        return User::query()->where('role', $role)->whereIn('email', $emails)->get()->keyBy('email')->sortKeys()->values();
    }

    private function date($model, $created, $updated): void
    {
        $model::withoutTimestamps(fn () => $model->forceFill(['created_at' => $created, 'updated_at' => $updated])->saveQuietly());
    }

    private function token(int $i): string
    {
        $hex = substr(hash('sha256', 'agrimarket-commerce-demo-v1-'.($i + 1)), 0, 32);
        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-4'.substr($hex, 13, 3).'-a'.substr($hex, 17, 3).'-'.substr($hex, 20, 12);
    }
}
