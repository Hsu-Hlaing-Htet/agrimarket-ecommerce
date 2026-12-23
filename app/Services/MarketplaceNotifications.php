<?php

namespace App\Services;

use App\Models\CustomerFeedback;
use App\Models\DeliveryAssignment;
use App\Models\DeliveryAttempt;
use App\Models\KycSubmission;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MarketplaceNotifications
{
    public function orderStatus(Order $order, OrderStatusHistory $history): void
    {
        $status = $history->to_status;
        $number = '#'.$order->id;
        $customer = route('customer.orders.show', $order);
        $farmer = route('farmer.orders.show', $order);
        $admin = route('admin.orders.show', $order);

        switch ($status) {
            case 'PENDING':
                $this->send([$order->farmer_id], 'order:'.$history->id.':farmer', 'New order '.$number, 'A customer placed an order. Review it in Orders.', $farmer);
                break;
            case 'PACKING':
                $this->send([$order->customer_id], 'order:'.$history->id.':customer', 'Order accepted '.$number, 'The farmer is preparing your order.', $customer);
                break;
            case 'READY_FOR_PICKUP':
                $this->send([$order->customer_id, ...$this->adminIds()], 'order:'.$history->id.':ready', 'Order ready '.$number, 'The order is ready for delivery assignment.', $customer, $admin);
                break;
            case 'ASSIGNED':
            case 'PICKED_UP':
            case 'IN_TRANSIT':
                $label = match ($status) { 'ASSIGNED' => 'Delivery assigned', 'PICKED_UP' => 'Order picked up', default => 'Order in transit' };
                $this->send([$order->customer_id, $order->farmer_id], 'order:'.$history->id.':progress', $label.' '.$number, 'Review the latest delivery progress.', $customer, null, $farmer);
                break;
            case 'DELIVERED':
            case 'REJECTED':
            case 'CANCELLED':
            case 'DELIVERY_FAILED':
                $label = strtolower(str_replace('_', ' ', $status));
                $this->send([$order->customer_id, $order->farmer_id, ...$this->adminIds()], 'order:'.$history->id.':result', 'Order '.$label.' '.$number, 'Review the order for its current status.', $customer, $admin, $farmer);
                break;
        }
    }

    public function payment(Payment $payment): void
    {
        if (! in_array($payment->status, ['PAID', 'FAILED', 'CANCELLED', 'REFUNDED'], true)) return;
        $order = $payment->order;
        if (! $order) return;
        $label = strtolower($payment->status);
        $this->send([$order->customer_id, $order->farmer_id, ...$this->adminIds()], 'payment:'.$payment->id.':'.$payment->status,
            'Payment '.$label.' for order #'.$order->id, 'View the order for payment details.',
            route('customer.orders.show', $order), route('admin.payments.show', $payment), route('farmer.orders.show', $order));
    }

    public function assignment(DeliveryAssignment $assignment): void
    {
        $order = $assignment->order;
        if (! $order) return;
        if ($assignment->status === 'PENDING') {
            $this->send([$assignment->agent_id], 'assignment:'.$assignment->id.':offer', 'New delivery assignment',
                'Order #'.$order->id.' needs your response.', route('delivery-agent.assignments.index'));
        } elseif (in_array($assignment->status, ['ACCEPTED', 'REJECTED', 'EXPIRED'], true)) {
            $this->send($this->adminIds(), 'assignment:'.$assignment->id.':'.$assignment->status,
                'Delivery assignment '.strtolower($assignment->status), 'Review assignment for order #'.$order->id.'.', route('admin.deliveries.show', $order));
            if ($assignment->status === 'EXPIRED') {
                $this->send([$assignment->agent_id], 'assignment:'.$assignment->id.':expired:agent', 'Delivery offer expired',
                    'The offer for order #'.$order->id.' has expired.', route('delivery-agent.assignments.index'));
            }
        }
    }

    public function deliveryReturnConfirmed(DeliveryAttempt $attempt): void
    {
        $this->send($this->adminIds(), 'delivery-attempt:'.$attempt->id.':returned',
            'Returned goods confirmed', 'The farmer confirmed the return for order #'.$attempt->order_id.'.',
            route('admin.deliveries.show', $attempt->order_id));
    }

    public function kyc(KycSubmission $submission): void
    {
        if ($submission->status === 'PENDING') {
            $this->send($this->adminIds(), 'kyc:'.$submission->id.':pending', 'New farmer registration',
                'A farmer submitted documents for review.', route('admin.farmers.show', $submission->farmer_id));
        } elseif (in_array($submission->status, ['APPROVED', 'REJECTED'], true)) {
            $this->send([$submission->farmer_id], 'kyc:'.$submission->id.':'.$submission->status,
                'KYC '.strtolower($submission->status), 'Review your verification status in Profile.', route('account.edit'));
        }
    }

    public function review(Review $review): void
    {
        $order = $review->orderItem?->order;
        if (! $order) return;
        $this->send([$order->farmer_id], 'review:'.$review->id.':'.$review->updated_at?->format('YmdHis.u'),
            'Product review received', 'A customer reviewed a product in order #'.$order->id.'.', route('farmer.orders.show', $order));
    }

    public function feedback(CustomerFeedback $feedback, bool $moderated): void
    {
        if ($moderated) {
            $this->send([$feedback->user_id], 'feedback:'.$feedback->id.':'.$feedback->status.':'.$feedback->updated_at?->format('YmdHis.u'),
                'Feedback visibility updated', 'Review the current visibility of your feedback.', route('customer.feedback.index'));
            return;
        }
        $this->send($this->adminIds(), 'feedback:'.$feedback->id.':submitted:'.$feedback->updated_at?->format('YmdHis.u'),
            'Customer feedback submitted', 'A customer submitted or updated platform feedback.', route('admin.feedback.index'));
    }

    public function accountStatus(User $user): void
    {
        $status = match ($user->account_status) { 'BANNED' => 'banned', 'SUSPENDED' => 'deactivated', default => 'active' };
        $this->send([$user->id], 'account:'.$user->id.':'.$user->account_status.':'.$user->updated_at?->format('YmdHis.u'),
            'Account '.$status, 'Your account status has changed.', route('account.edit'));
    }

    private function adminIds(): array
    {
        return User::query()->where('role', User::ROLE_ADMIN)->where('account_status', User::STATUS_ACTIVE)->pluck('id')->all();
    }

    private function send(array $recipients, string $event, string $title, string $message, string $url, ?string $adminUrl = null, ?string $farmerUrl = null): void
    {
        $recipients = array_values(array_unique(array_filter($recipients)));
        if (! $recipients) return;
        $write = static function () use ($recipients, $event, $title, $message, $url, $adminUrl, $farmerUrl): void {
            try {
                if (! Schema::hasTable('notifications')) return;
                $users = User::query()->whereIn('id', $recipients)->get(['id', 'role']);
                $now = now();
                foreach ($users as $user) {
                    $target = $user->role === User::ROLE_ADMIN && $adminUrl ? $adminUrl
                        : ($user->role === User::ROLE_FARMER && $farmerUrl ? $farmerUrl : $url);
                    $hash = hash('sha256', $event.'|'.$user->id);
                    $id = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-5'.substr($hash, 13, 3).'-8'.substr($hash, 17, 3).'-'.substr($hash, 20, 12);
                    DB::table('notifications')->insertOrIgnore([
                        'id' => $id, 'type' => 'marketplace', 'notifiable_type' => User::class, 'notifiable_id' => $user->id,
                        'data' => json_encode(['title' => $title, 'message' => $message, 'url' => $target], JSON_THROW_ON_ERROR),
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            } catch (Throwable $error) {
                Log::warning('Marketplace notification delivery failed.', ['event' => $event, 'exception' => $error]);
            }
        };
        if (DB::transactionLevel() > 0) DB::afterCommit($write);
        else $write();
    }
}
