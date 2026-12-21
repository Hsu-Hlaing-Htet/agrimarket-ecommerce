<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FarmerOrderService
{
    public function transition(User $farmer, Order $order, string $action): Order
    {
        return DB::transaction(function () use ($farmer, $order, $action): Order {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedOrder->farmer_id === $farmer->id, 404);
            $items = $lockedOrder->items()->orderBy('product_id')->lockForUpdate()->get();
            $products = Product::whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $payment = $lockedOrder->payment()->lockForUpdate()->firstOrFail();

            if ($action === 'reject') {
                $this->requireStatus($lockedOrder, 'PENDING');
                if ($lockedOrder->payment_method === 'MOCK_ONLINE') {
                    if ($payment->method !== 'MOCK_ONLINE' || $payment->status !== 'PAID' || ! $payment->paid_at || ! str_starts_with((string) $payment->reference, 'MOCK-')
                        || bccomp((string) $payment->amount_mmk, (string) $lockedOrder->total_mmk, 0) !== 0) {
                        throw ValidationException::withMessages(['payment' => 'Online payment must be confirmed before this order can be rejected.']);
                    }
                    $payment->status = 'REFUNDED';
                    $payment->refunded_at = now();
                } else {
                    if ($payment->method !== 'COD' || $payment->status !== 'PENDING' || $payment->paid_at) {
                        throw ValidationException::withMessages(['payment' => 'COD payment is not awaiting collection.']);
                    }
                    $payment->status = 'CANCELLED';
                }
                $payment->save();
                app(OrderStatusService::class)->transition($lockedOrder, 'REJECTED', $farmer);
            } elseif ($action === 'accept') {
                $this->requireStatus($lockedOrder, 'PENDING');
                if ($lockedOrder->payment_method === 'MOCK_ONLINE') {
                    if ($payment->method !== 'MOCK_ONLINE' || $payment->status !== 'PAID' || ! $payment->paid_at || ! str_starts_with((string) $payment->reference, 'MOCK-')
                        || bccomp((string) $payment->amount_mmk, (string) $lockedOrder->total_mmk, 0) !== 0) {
                        throw ValidationException::withMessages(['payment' => 'Only a successfully paid online order can be accepted.']);
                    }
                } elseif ($payment->method !== 'COD' || $payment->status !== 'PENDING') {
                    throw ValidationException::withMessages(['payment' => 'COD payment is not awaiting collection.']);
                }
                $categories = Category::whereIn('id', $products->pluck('category_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($items as $item) {
                    $product = $products->get($item->product_id);
                    if (! $product || $product->status !== 'ACTIVE' || $categories->get($product->category_id)?->status !== Category::STATUS_ACTIVE) {
                        throw ValidationException::withMessages(['order' => 'A product in this order is no longer available.']);
                    }
                    $reservedByOthers = (string) DB::table('order_items')->join('orders', 'orders.id', '=', 'order_items.order_id')
                        ->where('order_items.product_id', $product->id)->where('orders.status', 'PENDING')->where('orders.id', '<>', $lockedOrder->id)
                        ->selectRaw('COALESCE(SUM(order_items.quantity_kg),0) AS reserved')->value('reserved');
                    if (bccomp(bcsub((string) $product->stock_kg, $reservedByOthers, 2), (string) $item->quantity_kg, 2) < 0) {
                        throw ValidationException::withMessages(['order' => 'Available stock changed; this order cannot be accepted.']);
                    }
                    $product->stock_kg = bcsub((string) $product->stock_kg, (string) $item->quantity_kg, 2);
                    $product->save();
                }
                $lockedOrder->stock_deducted_at = now();
                app(OrderStatusService::class)->transition($lockedOrder, 'CONFIRMED', $farmer, $lockedOrder->stock_deducted_at);
                // Acceptance is recorded before preparation begins;
                // the farmer UI has no separate Prepare action.
                app(OrderStatusService::class)->transition($lockedOrder, 'PACKING', $farmer);
            } elseif ($action === 'preparing') {
                abort(404);
            } elseif ($action === 'ready') {
                $this->requireStatus($lockedOrder, 'PACKING');
                app(OrderStatusService::class)->transition($lockedOrder, 'READY_FOR_PICKUP', $farmer);
            } else {
                abort(404);
            }

            $lockedOrder->save();
            return $lockedOrder->fresh(['items', 'payment']);
        }, 3);
    }

    private function requireStatus(Order $order, string $expected): void
    {
        if ($order->status !== $expected) {
            throw ValidationException::withMessages(['order' => 'This order has already changed. Refresh and review its current status.']);
        }
    }
}
