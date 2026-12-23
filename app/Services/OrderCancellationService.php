<?php

namespace App\Services;

use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderCancellationService
{
    public function cancel(User $actor, Order $order, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($actor, $order, $reason): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $customer = $actor->hasRole(User::ROLE_CUSTOMER);
            $admin = $actor->hasRole(User::ROLE_ADMIN);
            abort_unless($actor->isActive() && (($customer && $locked->customer_id === $actor->id) || $admin), 403);

            if ($locked->status === 'CANCELLED') return $locked->fresh(['payment']);

            $allowed = $customer ? ['PENDING'] : ['PENDING', 'CONFIRMED', 'PACKING', 'READY_FOR_PICKUP'];
            if (! in_array($locked->status, $allowed, true)) {
                throw ValidationException::withMessages(['order' => __('This order cannot be cancelled at its current stage.')]);
            }
            if ($admin && trim((string) $reason) === '') {
                throw ValidationException::withMessages(['reason' => __('Enter a reason for cancellation.')]);
            }
            DeliveryAssignment::query()->where('order_id', $locked->id)->where('status', 'PENDING')
                ->where('expires_at', '<=', now())->lockForUpdate()->get()
                ->each(fn (DeliveryAssignment $expired) => app(DeliveryAssignmentService::class)->expire($expired));
            if (DeliveryAssignment::query()->where('order_id', $locked->id)
                ->whereIn('status', ['PENDING', 'ACCEPTED'])->whereNull('ended_at')->exists()) {
                throw ValidationException::withMessages(['order' => __('Resolve the active delivery assignment before cancelling this order.')]);
            }

            $payment = $locked->payment()->lockForUpdate()->firstOrFail();
            app(RefundService::class)->settleUnfulfilledOrder($locked, $payment);
            $locked->cancellation_reason = $admin ? trim((string) $reason) : 'Cancelled by customer before farmer acceptance.';
            app(OrderStatusService::class)->transition($locked, 'CANCELLED', $actor);

            return $locked->fresh(['payment']);
        }, 3);
    }
}
