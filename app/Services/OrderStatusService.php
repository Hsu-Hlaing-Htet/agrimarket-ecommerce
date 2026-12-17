<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use LogicException;

class OrderStatusService
{
    // Call with a fresh, locked order inside the caller's workflow transaction.
    // Workflow services retain responsibility for authorization and valid transitions.
    public function transition(Order $order, string $next, ?User $actor = null, $at = null): void
    {
        $this->requireTransaction($order);
        if (! in_array($next, Order::STATUSES, true)) throw new LogicException('Unknown order status.');
        $previous = $order->getRawOriginal('status');
        $fresh = $order->newQuery()->whereKey($order->id)->lockForUpdate()->firstOrFail();
        if ($fresh->status !== $previous) {
            throw ValidationException::withMessages(['order' => 'This order has already changed. Refresh and review its current status.']);
        }
        if ($previous === $next) return;
        $order->status = $next;
        $order->save();
        $history = $order->statusHistories()->create([
            'from_status' => $previous, 'to_status' => $next,
            'changed_by' => $actor?->id, 'created_at' => $at ?? now(),
        ]);
        app(MarketplaceNotifications::class)->orderStatus($order, $history);
        $order->unsetRelation('statusHistories');
    }

    public function recordCreation(Order $order, ?User $actor = null): void
    {
        $this->requireTransaction($order);
        $order->newQuery()->whereKey($order->id)->lockForUpdate()->firstOrFail();
        if ($order->status !== Order::STATUS_PENDING) throw new LogicException('Initial order status must be Pending.');
        if ($order->statusHistories()->exists()) return;
        $history = $order->statusHistories()->create([
            'from_status' => null, 'to_status' => Order::STATUS_PENDING,
            'changed_by' => $actor?->id, 'created_at' => $order->created_at,
        ]);
        app(MarketplaceNotifications::class)->orderStatus($order, $history);
        $order->unsetRelation('statusHistories');
    }

    private function requireTransaction(Order $order): void
    {
        if ($order->getConnection()->transactionLevel() < 1) {
            throw new LogicException('Order and history writes require a transaction.');
        }
    }
}
