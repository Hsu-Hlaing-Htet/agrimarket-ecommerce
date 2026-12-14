<?php

namespace App\Services;

use App\Models\DeliveryAssignment;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryAssignmentService
{
    public function offer(User $admin, Order $order, int $agentId): DeliveryAssignment
    {
        return DB::transaction(function () use ($admin, $order, $agentId): DeliveryAssignment {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (! $admin->hasRole(User::ROLE_ADMIN) || ! $admin->isActive()) abort(403);
            $this->expectStatus($lockedOrder, 'READY_FOR_PICKUP');

            DeliveryAssignment::query()->where('order_id', $lockedOrder->id)->where('status', 'PENDING')->where('expires_at', '<=', now())
                ->lockForUpdate()->get()->each(fn (DeliveryAssignment $expired) => $this->expire($expired));

            $agent = User::query()->whereKey($agentId)->lockForUpdate()->firstOrFail();
            if (! $agent->hasRole(User::ROLE_DELIVERY_AGENT) || ! $agent->isActive() || ! $agent->is_online) {
                throw ValidationException::withMessages(['agent_id' => 'Choose an active delivery agent who is online.']);
            }
            DeliveryAssignment::query()->where('agent_id', $agent->id)->where('status', 'PENDING')->where('expires_at', '<=', now())
                ->lockForUpdate()->get()->each(fn (DeliveryAssignment $expired) => $this->expire($expired));
            $busy = DeliveryAssignment::query()->whereIn('status', ['PENDING', 'ACCEPTED'])
                ->where(fn ($query) => $query->where('order_id', $lockedOrder->id)->orWhere('agent_id', $agent->id))->exists();
            if ($busy) throw ValidationException::withMessages(['agent_id' => 'This order or delivery agent already has an active assignment.']);

            return DeliveryAssignment::query()->create([
                'order_id' => $lockedOrder->id, 'agent_id' => $agent->id, 'offered_by_admin_id' => $admin->id, 'status' => 'PENDING',
                'offered_at' => now(), 'expires_at' => now()->addMinutes(5),
            ]);
        }, 3);
    }

    public function respond(User $agent, DeliveryAssignment $assignment, string $action, ?string $reason = null): DeliveryAssignment
    {
        return DB::transaction(function () use ($agent, $assignment, $action, $reason): DeliveryAssignment {
            $snapshot = DeliveryAssignment::query()->select('id', 'order_id')->whereKey($assignment->id)->firstOrFail();
            $order = Order::query()->whereKey($snapshot->order_id)->lockForUpdate()->firstOrFail();
            $locked = DeliveryAssignment::query()->whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $lockedAgent = User::query()->whereKey($agent->id)->lockForUpdate()->firstOrFail();
            abort_unless($lockedAgent->hasRole(User::ROLE_DELIVERY_AGENT) && $lockedAgent->isActive() && $lockedAgent->is_online && $locked->agent_id === $lockedAgent->id, 404);
            if ($locked->order_id !== $order->id) abort(404);

            if ($locked->status !== 'PENDING') throw ValidationException::withMessages(['assignment' => 'This offer is no longer active.']);
            if ($locked->expires_at->isPast()) {
                $this->expire($locked);
                return $locked->fresh();
            }

            if ($action === 'reject') {
                $locked->status = 'REJECTED';
                $locked->reason = $reason;
                $locked->ended_at = now();
                $locked->save();
                return $locked->fresh();
            }

            if ($action !== 'accept') abort(404);
            $this->expectStatus($order, 'READY_FOR_PICKUP');
            $locked->status = 'ACCEPTED';
            $locked->accepted_at = now();
            $locked->save();
            $order->status = 'ASSIGNED';
            $order->save();

            return $locked->fresh(['order', 'agent']);
        }, 3);
    }

    public function expire(DeliveryAssignment $assignment): void
    {
        if ($assignment->status !== 'PENDING' || $assignment->expires_at->isFuture()) return;
        $assignment->status = 'EXPIRED';
        $assignment->ended_at = now();
        $assignment->save();
    }

    private function expectStatus(Order $order, string $expected): void
    {
        if ($order->status !== $expected) throw ValidationException::withMessages(['order' => 'Only orders marked Ready can be assigned.']);
    }
}
