<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Validation\ValidationException;

class RefundService
{
    // The current online method is simulated. A real provider must confirm a refund
    // before this method can be used for a real collected payment.
    public function settleUnfulfilledOrder(Order $order, Payment $payment): void
    {
        if ($payment->order_id !== $order->id || $payment->method !== $order->payment_method) {
            throw ValidationException::withMessages(['payment' => __('The payment does not match this order.')]);
        }

        if ($payment->method === 'MOCK_ONLINE') {
            if ($payment->status !== 'PAID' || ! $payment->paid_at || $payment->refunded_at
                || ! str_starts_with((string) $payment->reference, 'MOCK-')
                || bccomp((string) $payment->amount_mmk, (string) $order->total_mmk, 0) !== 0) {
                throw ValidationException::withMessages(['payment' => __('The simulated payment cannot be refunded in its current state.')]);
            }
            $payment->status = 'REFUNDED';
            $payment->refunded_at = now();
        } elseif ($payment->method === 'COD') {
            if ($payment->status !== 'PENDING' || $payment->paid_at || $payment->refunded_at) {
                throw ValidationException::withMessages(['payment' => __('This cash payment cannot be cancelled in its current state.')]);
            }
            $payment->status = 'CANCELLED';
        } else {
            throw ValidationException::withMessages(['payment' => __('Unsupported payment method.')]);
        }

        $payment->save();
        app(MarketplaceNotifications::class)->payment($payment);
    }
}
