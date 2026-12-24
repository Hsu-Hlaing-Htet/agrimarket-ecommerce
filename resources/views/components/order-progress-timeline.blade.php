@props(['order'])
@php
    $stages = \App\Support\OrderProgress::stages($order);
    $terminal = in_array($order->status, ['REJECTED', 'CANCELLED', 'DELIVERY_FAILED'], true);
    $terminalEvent = $order->statusHistories->where('to_status', $order->status)->last();
    $message = match ($order->status) {
        'PENDING' => 'Waiting for farmer acceptance.',
        'CONFIRMED' => 'The farmer accepted this order.',
        'PACKING' => 'The farmer is preparing this order.',
        'READY_FOR_PICKUP' => 'This order is ready for delivery assignment.',
        'ASSIGNED' => 'A delivery agent accepted this assignment.',
        'PICKED_UP' => 'The delivery agent picked up this order.',
        'IN_TRANSIT' => 'This order is on its way to the customer.',
        'DELIVERED' => 'This order was delivered successfully.',
        'REJECTED' => 'The farmer rejected this order.',
        'CANCELLED' => 'This order was cancelled.',
        'DELIVERY_FAILED' => 'Delivery failed and is awaiting resolution.',
        default => 'Order status updates are shown here.',
    };
@endphp
<aside class="order-progress" aria-label="{{ __('Order progress') }}">
    <h2 class="admin-section-heading"><x-admin.icon name="category" size="22" />{{ __('Order Progress') }}</h2>
    <ol class="order-progress__steps is-animated">
        @foreach ($stages as $stage)
            <li class="order-progress__step {{ $stage['complete'] ? 'is-complete' : '' }} {{ $stage['current'] ? 'is-current' : '' }}" style="--step-index:{{ $loop->index }}" @if($stage['current']) aria-current="step" @endif>
                <span class="order-progress__dot"><x-admin.icon :name="$stage['icon']" size="16" /></span>
                <div><strong>{{ __($stage['label']) }}</strong>
                    @if ($stage['time'])<time datetime="{{ $stage['time']->toIso8601String() }}">{{ $stage['time']->format('d M Y, H:i') }}</time>
                    @else<span>{{ __($stage['complete'] ? 'Completed' : ($stage['current'] ? 'Current status' : ($terminal ? 'Not reached' : 'Upcoming stage'))) }}</span>@endif
                </div>
            </li>
        @endforeach
    </ol>
    @if ($terminal)
        <div class="order-progress__terminal"><span class="order-progress__terminal-mark"><x-admin.icon name="clock" size="18" /></span><div><strong>{{ __($order->status === 'DELIVERY_FAILED' ? 'Failed' : ucwords(strtolower(str_replace('_', ' ', $order->status)))) }}</strong>@if($terminalEvent)<time datetime="{{ $terminalEvent->created_at->toIso8601String() }}">{{ $terminalEvent->created_at->format('d M Y, H:i') }}</time>@endif</div></div>
    @endif
    <p class="order-progress__message"><x-admin.icon name="help" size="18" /><span>{{ __($message) }}</span></p>
    @if($order->payment?->status === 'REFUNDED' && $order->payment->refunded_at)<p class="order-progress__refund">{{ __($order->payment->method === 'MOCK_ONLINE' ? 'Simulated refund' : 'Refunded') }} {{ $order->payment->refunded_at->format('d M Y, H:i') }}</p>@endif
</aside>
