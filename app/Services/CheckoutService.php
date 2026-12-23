<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\DeliveryFee;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\FarmerRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function preview(User $customer, User $farmer): array
    {
        $this->validateParticipants($customer, $farmer);
        $fee = $this->deliveryFee();
        $items = CartItem::query()->where('customer_id', $customer->id)
            ->whereHas('product', fn ($query) => $query->where('farmer_id', $farmer->id))
            ->with(['product.category', 'product.images'])->orderBy('product_id')->get();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'This farmer has no products in your cart.']);
        }
        foreach ($items as $item) {
            $product = $item->product;
            $this->validateQuantity((string) $item->quantity_kg);
            if (! $product || $product->trashed() || $product->status !== 'ACTIVE' || $product->category?->status !== Category::STATUS_ACTIVE
                || bccomp((string) $item->quantity_kg, $this->availableStock($product), 2) > 0) {
                throw ValidationException::withMessages(['cart' => 'A cart product is unavailable or exceeds available stock.']);
            }
        }

        return $this->quote($customer, $farmer, $items, $fee);
    }

    public function place(User $customer, User $farmer, string $token, string $quoteSignature, string $method): Order
    {
        return DB::transaction(function () use ($customer, $farmer, $token, $quoteSignature, $method): Order {
            $lockedCustomer = User::whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $existing = Order::where('checkout_token', $token)->first();
            if ($existing) {
                abort_unless($existing->customer_id === $customer->id && $existing->farmer_id === $farmer->id, 404);
                if ($existing->payment_method !== $method || ! $existing->payment
                    || ($method === 'MOCK_ONLINE' && $existing->payment->status !== 'PAID')) {
                    throw ValidationException::withMessages(['payment_method' => 'This checkout has already changed. Review your cart and start a new checkout.']);
                }
                return $existing;
            }
            $lockedFarmer = User::whereKey($farmer->id)->lockForUpdate()->firstOrFail();
            $this->validateParticipants($lockedCustomer, $lockedFarmer);
            $fee = $this->deliveryFee(true);
            $initialItems = CartItem::query()->where('customer_id', $lockedCustomer->id)
                ->whereHas('product', fn ($query) => $query->where('farmer_id', $lockedFarmer->id))
                ->orderBy('product_id')->get();
            if ($initialItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'This farmer has no products in your cart.']);
            }
            $productIds = $initialItems->pluck('product_id')->sort()->values()->all();
            $products = Product::whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $categories = Category::whereIn('id', $products->pluck('category_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $items = CartItem::where('customer_id', $lockedCustomer->id)->whereIn('product_id', $productIds)
                ->orderBy('product_id')->lockForUpdate()->get();
            if ($items->count() !== count($productIds)) {
                throw ValidationException::withMessages(['cart' => 'Your cart changed. Review it before checkout.']);
            }
            foreach ($items as $item) {
                $product = $products->get($item->product_id);
                if (! $product || $product->farmer_id !== $lockedFarmer->id || $product->status !== 'ACTIVE'
                    || $categories->get($product->category_id)?->status !== Category::STATUS_ACTIVE) {
                    throw ValidationException::withMessages(['cart' => 'A product is no longer available.']);
                }
                $this->validateQuantity((string) $item->quantity_kg);
                if (bccomp((string) $item->quantity_kg, $this->availableStock($product), 2) > 0) {
                    throw ValidationException::withMessages(['cart' => 'A product exceeds available stock.']);
                }
                $item->setRelation('product', $product);
            }
            $quote = $this->quote($lockedCustomer, $lockedFarmer, $items, $fee);
            if (! hash_equals($quote['signature'], $quoteSignature)) {
                throw ValidationException::withMessages(['cart' => 'Cart details, price, delivery fee or address changed. Review the updated checkout before placing your order.']);
            }
            $order = Order::create([
                'customer_id' => $lockedCustomer->id,
                'farmer_id' => $lockedFarmer->id,
                'checkout_token' => $token,
                'status' => 'PENDING',
                'payment_method' => $method,
                'subtotal_mmk' => $quote['subtotal'],
                'delivery_fee_mmk' => $quote['fee'],
                'total_mmk' => $quote['total'],
                'customer_name' => $lockedCustomer->full_name,
                'customer_phone' => $lockedCustomer->phone,
                'delivery_address' => $lockedCustomer->address,
                'delivery_township' => $lockedCustomer->township,
                'farmer_name' => $lockedFarmer->full_name,
                'farmer_phone' => $lockedFarmer->phone,
                'pickup_address' => $lockedFarmer->address,
                'pickup_township' => $lockedFarmer->township,
            ]);
            foreach ($quote['lines'] as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_name' => $line['product']->name,
                    'unit_price_mmk_per_kg' => $line['price'],
                    'quantity_kg' => $line['quantity'],
                    'subtotal_mmk' => $line['subtotal'],
                ]);
            }
            $payment = $order->payment()->create([
                'method' => $method,
                'status' => $method === 'MOCK_ONLINE' ? 'PAID' : 'PENDING',
                'amount_mmk' => $quote['total'],
                'reference' => $method === 'MOCK_ONLINE' ? 'MOCK-'.$order->id.'-'.substr(hash('sha256', $token), 0, 12) : null,
                'paid_at' => $method === 'MOCK_ONLINE' ? now() : null,
            ]);
            // Farmer review begins only after the simulated online payment is recorded.
            app(OrderStatusService::class)->recordCreation($order, $lockedCustomer);
            if ($method === 'MOCK_ONLINE') app(MarketplaceNotifications::class)->payment($payment);
            CartItem::whereIn('id', $items->pluck('id'))->delete();

            return $order;
        }, 3);
    }

    private function validateParticipants(User $customer, User $farmer): void
    {
        if (! $customer->hasRole(User::ROLE_CUSTOMER) || ! $customer->isActive() || ! $customer->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['cart' => 'An active, email-verified customer account is required.']);
        }
        if (! $farmer->canSell()) {
            throw ValidationException::withMessages(['cart' => 'This farmer is not accepting new orders.']);
        }
        if (! $customer->phone || ! $customer->address || ! $customer->township) {
            throw ValidationException::withMessages(['cart' => 'Add your phone and delivery address in Profile before checkout.']);
        }
        $supported = array_map($this->normalizeTownship(...), config('checkout.supported_townships', []));
        if (($customer->state_region && $customer->state_region !== 'MMR013')
            || ! in_array($this->normalizeTownship($customer->township), $supported, true)
            || ! $this->townshipMatchesRegion($customer)) {
            throw ValidationException::withMessages(['cart' => 'Delivery is not available for your registered township.']);
        }
        $profile = $farmer->farmerProfile;
        if (! $profile || ! $farmer->address || ! $farmer->township || ! $farmer->phone
            || ! $this->townshipMatchesRegion($farmer)) {
            throw ValidationException::withMessages(['cart' => 'This farmer has no complete pickup address.']);
        }
    }

    private function townshipMatchesRegion(User $user): bool
    {
        // Older accounts may have a township but no region yet. Their saved
        // township remains usable until the next profile update supplies both.
        if (! $user->state_region) return true;

        $townships = FarmerRegistration::locations()[$user->state_region]['townships'] ?? [];

        return in_array($this->normalizeTownship($user->township),
            array_map($this->normalizeTownship(...), array_values($townships)), true);
    }

    private function normalizeTownship(string $township): string
    {
        $name = mb_strtolower(trim($township));

        return $name === 'kamaryut' ? 'kamayut' : $name;
    }

    private function deliveryFee(bool $lock = false): string
    {
        $query = DeliveryFee::whereKey(1);
        $fee = ($lock ? $query->lockForUpdate() : $query)->first();
        if (! $fee || bccomp((string) $fee->amount_mmk, '0', 0) < 0) {
            throw ValidationException::withMessages(['cart' => 'Delivery fee has not been configured.']);
        }
        return (string) $fee->amount_mmk;
    }

    private function quote(User $customer, User $farmer, $items, string $fee): array
    {
        $subtotal = '0';
        $lines = [];
        foreach ($items as $item) {
            $product = $item->product;
            $price = (string) $product->price_mmk_per_kg;
            $quantity = (string) $item->quantity_kg;
            $lineSubtotal = bcdiv(bcadd(bcmul($price, $quantity, 2), '0.50', 2), '1', 0);
            if (bccomp($lineSubtotal, '99999999999999', 0) > 0) {
                throw ValidationException::withMessages(['cart' => 'Cart amount exceeds the supported limit.']);
            }
            $subtotal = bcadd($subtotal, $lineSubtotal, 0);
            $lines[] = ['product' => $product, 'price' => $price, 'quantity' => $quantity, 'subtotal' => $lineSubtotal];
        }
        $total = bcadd($subtotal, $fee, 0);
        if (bccomp($total, '99999999999999', 0) > 0) {
            throw ValidationException::withMessages(['cart' => 'Cart total exceeds the supported limit.']);
        }
        $signature = hash_hmac('sha256', json_encode([
            $customer->id, $farmer->id, $customer->phone, $customer->address, $customer->state_region, $customer->township,
            $farmer->phone, $farmer->address, $farmer->state_region, $farmer->township,
            $fee, array_map(fn ($line) => [$line['product']->id, $line['quantity'], $line['price']], $lines),
        ], JSON_THROW_ON_ERROR), config('app.key'));

        return compact('lines', 'subtotal', 'fee', 'total', 'signature');
    }

    private function validateQuantity(string $quantity): void
    {
        if (bccomp($quantity, '0.25', 2) < 0 || bccomp(bcmod(bcmul($quantity, '100', 0), '25'), '0', 0) !== 0) {
            throw ValidationException::withMessages(['cart' => 'Cart quantities must use 0.25 kg steps.']);
        }
    }

    private function availableStock(Product $product): string
    {
        $reserved = (string) (DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $product->id)->where('orders.status', 'PENDING')
            ->selectRaw('COALESCE(SUM(order_items.quantity_kg), 0) AS reserved')->value('reserved') ?? '0');
        $available = bcsub((string) $product->stock_kg, $reserved, 2);
        return bccomp($available, '0', 2) < 0 ? '0.00' : $available;
    }
}
