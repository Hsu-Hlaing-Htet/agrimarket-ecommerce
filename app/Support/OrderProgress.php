<?php

namespace App\Support;

use App\Models\Order;

class OrderProgress
{
    public static function evidence(Order $order): array
    {
        $events = [];
        $add = function (string $status, $at, ?int $actor = null) use (&$events, $order): void {
            if ($at && $at->gte($order->created_at) && $at->lte(now())) {
                $events[] = ['to_status' => $status, 'created_at' => $at, 'changed_by' => $actor];
            }
        };
        $add('PENDING', $order->created_at, $order->customer_id);
        $add('CONFIRMED', $order->stock_deducted_at, $order->farmer_id);
        foreach ($order->deliveryAssignments as $assignment) {
            $add('ASSIGNED', $assignment->accepted_at, $assignment->agent_id);
            if ($assignment->status === 'COMPLETED') $add('DELIVERED', $assignment->ended_at, $assignment->agent_id);
        }
        usort($events, fn ($a, $b) => $a['created_at'] <=> $b['created_at']);
        return $events;
    }

    public static function stages(Order $order): array
    {
        $labels = ['Order Placed', 'Accepted', 'Preparing', 'Ready', 'Agent Assigned', 'Picked Up', 'In Transit', 'Delivered'];
        $icons = ['shopping-bag', 'circle-check', 'product', 'package-check', 'user-check', 'hand', 'delivery', 'circle-check'];
        $events = collect(self::evidence($order))->concat($order->statusHistories);
        $times = [];
        foreach ($events as $event) {
            $status = $event['to_status'];
            $at = $event['created_at'];
            if (! isset($times[$status]) || $at->gt($times[$status])) $times[$status] = $at;
        }
        $terminal = in_array($order->status, ['REJECTED', 'CANCELLED', 'DELIVERY_FAILED'], true);
        $active = array_search($order->status, Order::STAGES, true);
        $reached = $active === false ? 0 : $active;
        foreach (array_keys($times) as $status) {
            $index = array_search($status, Order::STAGES, true);
            if ($index !== false) $reached = max($reached, $index);
        }
        // A recorded exception's predecessor proves progression, but not its timestamp.
        foreach ($order->statusHistories as $event) {
            $index = array_search($event->from_status, Order::STAGES, true);
            if ($index !== false) $reached = max($reached, $index);
        }
        $stages = [];
        foreach (Order::STAGES as $index => $status) {
            $complete = $terminal ? $index <= $reached : ($index < $active || $order->status === 'DELIVERED' || isset($times[$status]) && $index !== $active);
            $current = ! $terminal && $order->status !== 'DELIVERED' && $status === $order->status;
            $stages[] = compact('status', 'complete', 'current') + ['label' => $labels[$index], 'icon' => $icons[$index], 'time' => $times[$status] ?? null];
        }
        return $stages;
    }
}
