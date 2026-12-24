@props([
    'variant' => 'placed',
    'order',
    'deliveryAgent' => null,
    'inModal' => false,
])

<section {{ $attributes->class(['order-ticket', 'order-ticket--'.$variant]) }} aria-labelledby="order-ticket-title">
    <span class="order-ticket__notch order-ticket__notch--left" aria-hidden="true"></span>
    <span class="order-ticket__notch order-ticket__notch--right" aria-hidden="true"></span>
    <header class="order-ticket__header">
        <span class="order-ticket__success-icon"><x-admin.icon name="check" size="28" /></span>
        <h2 id="order-ticket-title">{{ __($variant === 'completed' ? 'Order Completed' : 'Order Placed Successfully') }}</h2>
        <p>{{ __($variant === 'completed' ? 'Your order has been delivered.' : 'Your order is waiting for the farmer to accept it.') }}</p>
    </header>
    <div class="order-ticket__details">
        <div><span>{{ __('Order number') }}</span><strong>#{{ $order->id }}</strong></div>
        <div><span>{{ __('Farmer') }}</span><strong>{{ $order->farmer_name }}</strong></div>
        @if ($variant === 'completed')
            <div><span>{{ __('Delivery agent') }}</span><strong>{{ $deliveryAgent?->full_name ?? '—' }}</strong></div>
            <div><span>{{ __('Payment / delivery') }}</span><strong>{{ __(ucwords(strtolower($order->payment?->status ?? '—'))) }} / {{ __($order->status === 'DELIVERY_FAILED' ? 'Failed' : ucwords(strtolower(str_replace('_', ' ', $order->status)))) }}</strong></div>
            <div><span>{{ __('Completed') }}</span><strong>{{ $order->completed_at?->format('d M Y, H:i') ?? '—' }}</strong></div>
        @else
            <div><span>{{ __('Payment status') }}</span><x-admin.status-badge :status="$order->payment?->status ?? 'PENDING'" :label="$order->payment?->status ?? '—'" /></div>
            <div><span>{{ __('Order date') }}</span><strong>{{ $order->created_at->format('d M Y, H:i') }}</strong></div>
        @endif
        <div class="order-ticket__total"><span>{{ __('Total MMK') }}</span><strong>{{ number_format((int) $order->total_mmk) }} MMK</strong></div>
    </div>
    <footer class="order-ticket__actions">
        @if($inModal)
            <x-button type="button" variant="quiet" data-dialog-close>{{ __('View Order Details') }}</x-button>
        @else
            <x-button :href="route('customer.orders.show', $order)" variant="quiet">{{ __('View Order Details') }}</x-button>
        @endif
        <x-button :href="route('marketplace')" variant="primary">{{ __('Continue Shopping') }}</x-button>
    </footer>
</section>
