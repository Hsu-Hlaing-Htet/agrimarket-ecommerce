<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderReviewController extends Controller
{
    public function store(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        return $this->save($request, $order, $item, false);
    }

    public function update(Request $request, Order $order, OrderItem $item): RedirectResponse
    {
        return $this->save($request, $order, $item, true);
    }

    private function save(Request $request, Order $order, OrderItem $item, bool $editing): RedirectResponse
    {
        abort_unless($order->customer_id === $request->user()->id && $item->order_id === $order->id, 404);
        abort_unless($order->status === 'DELIVERED' && $order->payment()->where('status', 'PAID')->exists(), 403);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'min:3', 'max:5000'],
        ]);

        DB::transaction(function () use ($request, $order, $item, $data, $editing): void {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($lockedOrder->customer_id === $request->user()->id, 404);
            $payment = $lockedOrder->payment()->lockForUpdate()->first();
            abort_unless($lockedOrder->status === 'DELIVERED' && $payment?->status === 'PAID', 403);
            $lockedItem = OrderItem::query()->where('order_id', $lockedOrder->id)->findOrFail($item->id);
            $review = Review::query()->where('order_item_id', $lockedItem->id)->lockForUpdate()->first();

            if ($editing) {
                abort_unless($review && $review->customer_id === $request->user()->id, 404);
                $review->update(['rating' => $data['rating'], 'comment' => trim($data['comment'])]);
                return;
            }

            if ($review) {
                throw ValidationException::withMessages(['review' => 'You have already reviewed this purchased item. Edit your existing review instead.']);
            }

            $lockedItem->review()->create([
                'customer_id' => $request->user()->id,
                'rating' => $data['rating'],
                'comment' => trim($data['comment']),
            ]);
        });

        return redirect()->route('customer.orders.show', $order)->with('success', $editing ? 'Review updated.' : 'Review submitted.');
    }
}
