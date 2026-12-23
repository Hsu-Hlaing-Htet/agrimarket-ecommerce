<?php

namespace App\Services;

use App\Models\DeliveryAssignment;
use App\Models\DeliveryAttempt;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryRecoveryService
{
    public const MAX_FAILED_ATTEMPTS = 3;

    public function fail(User $agent, DeliveryAssignment $assignment, string $reason): void
    {
        if (trim($reason) === '') throw ValidationException::withMessages(['reason' => __('Enter a reason for delivery failure.')]);
        DB::transaction(function () use ($agent, $assignment, $reason): void {
            $snapshot = DeliveryAssignment::query()->select('order_id')->findOrFail($assignment->id);
            $order = Order::query()->whereKey($snapshot->order_id)->lockForUpdate()->firstOrFail();
            $locked = DeliveryAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            abort_unless($agent->hasRole(User::ROLE_DELIVERY_AGENT) && $agent->isActive() && $locked->agent_id === $agent->id, 404);
            if ($locked->status !== 'ACCEPTED' || ! in_array($order->status, ['ASSIGNED', 'PICKED_UP', 'IN_TRANSIT'], true)) {
                throw ValidationException::withMessages(['assignment' => __('This delivery can no longer be reported as failed.')]);
            }
            if ($this->failedAttemptCount($order) >= self::MAX_FAILED_ATTEMPTS) {
                throw ValidationException::withMessages(['assignment' => __('This delivery has reached the maximum number of failed attempts.')]);
            }
            $failedAt = now();
            $order->deliveryAttempts()->create([
                'delivery_assignment_id' => $locked->id,
                'failed_by' => $agent->id,
                'from_status' => $order->status,
                'reason' => trim($reason),
                'failed_at' => $failedAt,
            ]);
            app(OrderStatusService::class)->transition($order, 'DELIVERY_FAILED', $agent, $failedAt);
            // Keep the accepted assignment active. Its agent remains responsible for custody.
        }, 3);
    }

    public function confirmReturn(User $farmer, Order $order): void
    {
        DB::transaction(function () use ($farmer, $order): void {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($farmer->hasRole(User::ROLE_FARMER) && $farmer->isActive() && $locked->farmer_id === $farmer->id, 404);
            $attempt = $this->unresolvedAttempt($locked);
            $this->activeAssignment($locked, $attempt);
            if (! $this->hadCustody($attempt)) {
                throw ValidationException::withMessages(['order' => __('No picked-up goods require return confirmation.')]);
            }
            if ($attempt->return_confirmed_at) return;
            $attempt->return_confirmed_by = $farmer->id;
            $attempt->return_confirmed_at = now();
            $attempt->save();
            app(MarketplaceNotifications::class)->deliveryReturnConfirmed($attempt);
        }, 3);
    }

    public function retry(User $admin, Order $order): void
    {
        DB::transaction(function () use ($admin, $order): void {
            $locked = $this->lockedAdminOrder($admin, $order);
            $attempt = $this->unresolvedAttempt($locked);
            $this->assertCanRecover($locked);
            if ($attempt->return_confirmed_at) {
                throw ValidationException::withMessages(['order' => __('Returned goods must be reassigned or cancelled.')]);
            }
            $assignment = $this->activeAssignment($locked, $attempt);
            $this->assertPaymentState($locked);
            $agent = User::query()->whereKey($assignment->agent_id)->lockForUpdate()->firstOrFail();
            if (! $agent->hasRole(User::ROLE_DELIVERY_AGENT) || ! $agent->isActive() || ! $agent->is_online) {
                throw ValidationException::withMessages(['order' => __('The assigned agent must be active and online to retry.')]);
            }
            $next = $this->hadCustody($attempt) ? 'IN_TRANSIT' : 'ASSIGNED';
            $this->resolve($attempt, $admin, 'RETRY');
            app(OrderStatusService::class)->transition($locked, $next, $admin);
        }, 3);
    }

    public function reassign(User $admin, Order $order, int $newAgentId): void
    {
        DB::transaction(function () use ($admin, $order, $newAgentId): void {
            $locked = $this->lockedAdminOrder($admin, $order);
            $attempt = $this->unresolvedAttempt($locked);
            $this->assertCanRecover($locked);
            $assignment = $this->activeAssignment($locked, $attempt);
            $this->assertPaymentState($locked);
            if ($this->hadCustody($attempt) && ! $attempt->return_confirmed_at) {
                throw ValidationException::withMessages(['order' => __('The farmer must confirm the returned goods before reassignment.')]);
            }
            if ($assignment->agent_id === $newAgentId) {
                throw ValidationException::withMessages(['agent_id' => __('Choose a different delivery agent for reassignment.')]);
            }
            $assignment->status = 'FAILED';
            $assignment->reason = $attempt->reason;
            $assignment->ended_at = now();
            $assignment->save();
            $this->resolve($attempt, $admin, 'REASSIGN');
            app(OrderStatusService::class)->transition($locked, 'READY_FOR_PICKUP', $admin);
            app(DeliveryAssignmentService::class)->offer($admin, $locked, $newAgentId);
        }, 3);
    }

    public function cancel(User $admin, Order $order, string $reason): void
    {
        if (trim($reason) === '') throw ValidationException::withMessages(['reason' => __('Enter a reason for cancellation.')]);
        DB::transaction(function () use ($admin, $order, $reason): void {
            $locked = $this->lockedAdminOrder($admin, $order);
            $attempt = $this->unresolvedAttempt($locked);
            if ($this->failedAttemptCount($locked) < self::MAX_FAILED_ATTEMPTS) {
                throw ValidationException::withMessages(['order' => __('Resolve the remaining delivery attempts before finalizing this failure.')]);
            }
            $assignment = $this->activeAssignment($locked, $attempt);
            if ($this->hadCustody($attempt) && ! $attempt->return_confirmed_at) {
                throw ValidationException::withMessages(['order' => __('The farmer must confirm the returned goods before cancellation.')]);
            }
            $assignment->status = 'FAILED';
            $assignment->reason = $attempt->reason;
            $assignment->ended_at = now();
            $assignment->save();
            $payment = $locked->payment()->lockForUpdate()->firstOrFail();
            app(RefundService::class)->settleUnfulfilledOrder($locked, $payment);
            $locked->cancellation_reason = trim($reason);
            $this->resolve($attempt, $admin, 'CANCEL');
            app(OrderStatusService::class)->transition($locked, 'CANCELLED', $admin);
            // Stock remains deducted. Only a separate farmer inspection may restore sellable goods.
        }, 3);
    }

    private function lockedAdminOrder(User $admin, Order $order): Order
    {
        abort_unless($admin->hasRole(User::ROLE_ADMIN) && $admin->isActive(), 403);
        return Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
    }

    private function unresolvedAttempt(Order $order): DeliveryAttempt
    {
        if ($order->status !== 'DELIVERY_FAILED') {
            throw ValidationException::withMessages(['order' => __('This order is not awaiting delivery recovery.')]);
        }
        $attempt = DeliveryAttempt::query()->where('order_id', $order->id)->whereNull('resolved_at')
            ->orderByDesc('id')->lockForUpdate()->first();
        if (! $attempt) throw ValidationException::withMessages(['order' => __('No unresolved delivery failure was found.')]);
        return $attempt;
    }

    private function activeAssignment(Order $order, DeliveryAttempt $attempt): DeliveryAssignment
    {
        $assignment = DeliveryAssignment::query()->whereKey($attempt->delivery_assignment_id)->lockForUpdate()->firstOrFail();
        if ($assignment->order_id !== $order->id || $assignment->status !== 'ACCEPTED' || $assignment->ended_at) {
            throw ValidationException::withMessages(['assignment' => __('The failed assignment is no longer active.')]);
        }
        return $assignment;
    }

    private function hadCustody(DeliveryAttempt $attempt): bool
    {
        return in_array($attempt->from_status, ['PICKED_UP', 'IN_TRANSIT'], true);
    }

    private function failedAttemptCount(Order $order): int
    {
        return $order->deliveryAttempts()->count();
    }

    private function assertCanRecover(Order $order): void
    {
        if ($this->failedAttemptCount($order) >= self::MAX_FAILED_ATTEMPTS) {
            throw ValidationException::withMessages(['order' => __('Three failed delivery attempts have been recorded. Retry and reassignment are no longer available.')]);
        }
    }

    private function assertPaymentState(Order $order): void
    {
        $payment = $order->payment()->lockForUpdate()->firstOrFail();
        $expected = $order->payment_method === 'MOCK_ONLINE' ? 'PAID' : 'PENDING';
        if ($payment->method !== $order->payment_method || $payment->status !== $expected) {
            throw ValidationException::withMessages(['payment' => __('The payment state is not valid for delivery recovery.')]);
        }
    }

    private function resolve(DeliveryAttempt $attempt, User $admin, string $resolution): void
    {
        $attempt->resolved_by = $admin->id;
        $attempt->resolution = $resolution;
        $attempt->resolved_at = now();
        $attempt->save();
    }
}
