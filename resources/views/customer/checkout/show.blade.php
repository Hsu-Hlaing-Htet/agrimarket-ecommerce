@extends('layouts.app', ['title' => 'Order Details · AgriMarket'])

@section('content')
@php
    $steps = [
        'PENDING' => ['Order Placed', 'Waiting for farmer acceptance'],
        'CONFIRMED' => ['Accepted', 'Your order has been accepted'],
        'PACKING' => ['Preparing', 'Farmer is preparing your order'],
        'READY_FOR_PICKUP' => ['Ready', 'Order is ready for delivery'],
        'ASSIGNED' => ['Agent Assigned', 'A delivery agent has been assigned'],
        'PICKED_UP' => ['Picked Up', 'The agent has picked up your order'],
        'IN_TRANSIT' => ['In Transit', 'Your order is on the way'],
        'DELIVERED' => ['Delivered', 'Order delivered successfully'],
    ];
    $sequence = array_keys($steps);
    $terminal = in_array($order->status, ['REJECTED', 'CANCELLED', 'DELIVERY_FAILED'], true);
    $activeIndex = array_search($order->status, $sequence, true);
    $statusMessage = match ($order->status) {
        'PENDING' => 'Your order is waiting for the farmer to accept it.',
        'CONFIRMED' => 'The farmer accepted your order. Stock has been reserved for you.',
        'PACKING' => 'The farmer is preparing the products in your order.',
        'READY_FOR_PICKUP' => 'Your order is ready and waiting for delivery assignment.',
        'ASSIGNED' => 'A delivery agent has been assigned to your order.',
        'PICKED_UP' => 'The delivery agent has picked up your order.',
        'IN_TRANSIT' => 'Your order is on its way to the registered address.',
        'DELIVERED' => 'Your order has been delivered.',
        'REJECTED' => 'The farmer could not accept this order.',
        'CANCELLED' => 'This order has been cancelled.',
        'DELIVERY_FAILED' => 'Delivery could not be completed. The order is awaiting resolution.',
        default => 'Order status is being updated.',
    };
@endphp
<div class="page-shell cart-page order-detail-page">
    @if (session()->has('success') && $order->status === 'PENDING')
        <x-customer.order-ticket :order="$order" variant="placed" class="order-detail__confirmation" />
    @endif
    <header class="order-detail__heading">
        <div class="order-detail__title-wrap">
            <a class="order-detail__back" href="{{ route('customer.orders.index') }}"><x-admin.icon name="chevron-left" size="17" />Back to Orders</a>
            <h1>Order Details</h1>
        </div>
        <x-admin.status-badge :status="$order->status" :label="($order->status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_', ' ', $order->status))))" />
    </header>
    <div class="order-detail__layout">
        <article class="order-receipt">
            <header class="order-receipt__heading"><span class="order-receipt__icon"><x-admin.icon name="cart" size="23" /></span><div><h2>Order #{{ $order->id }}</h2><time datetime="{{ $order->created_at->toIso8601String() }}">Placed on {{ $order->created_at->format('d M Y, H:i') }}</time></div></header>
            <section class="order-receipt__section order-receipt__farmer"><h2><x-admin.icon name="farmer" size="21" />Farmer</h2><div class="order-receipt__farmer-info"><x-portal.avatar :user="$order->farmer" /><div><strong>{{ $order->farmer_name }}</strong><span>{{ $order->farmer_phone }}</span><span class="order-receipt__address"><x-admin.icon name="home" size="16" />{{ $order->pickup_address }}, {{ $order->pickup_township }}</span></div></div></section>
            <section class="order-receipt__section"><h2><x-admin.icon name="product" size="21" />Ordered Products</h2><div class="order-detail__items">
                @foreach ($order->items as $item)
                    @php
                        $image = $item->product?->images->firstWhere('is_main', true) ?? $item->product?->images->first();
                    @endphp
                    <article class="order-detail__item">
                        @if ($image)<img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="{{ $item->product_name }}" loading="lazy">@else<div class="cart-line__placeholder"><x-admin.icon name="product" size="22" /></div>@endif
                        <div><h3>{{ $item->product_name }}</h3><p>{{ number_format((int) $item->unit_price_mmk_per_kg) }} MMK/kg · {{ rtrim(rtrim((string) $item->quantity_kg, '0'), '.') }} kg</p></div>
                        <strong>× {{ rtrim(rtrim((string) $item->quantity_kg, '0'), '.') }} <span>{{ number_format((int) $item->subtotal_mmk) }} MMK</span></strong>
                    </article>
                @endforeach
            </div>
                <div class="order-detail__totals"><div><span>Subtotal</span><strong>{{ number_format((int) $order->subtotal_mmk) }} MMK</strong></div><div><span>Delivery fee</span><strong>{{ number_format((int) $order->delivery_fee_mmk) }} MMK</strong></div><div class="order-detail__grand-total"><span>Total Amount</span><strong>{{ number_format((int) $order->total_mmk) }} MMK</strong></div></div>
            </section>
            <div class="order-receipt__bottom">
                <section><h2><x-admin.icon name="payment" size="20" />Payment Information</h2><dl><div><dt>Payment method</dt><dd>{{ $order->payment_method === 'COD' ? 'Cash on Delivery (COD)' : 'Mock Online Payment' }}</dd></div><div><dt>Payment status</dt><dd><x-admin.status-badge :status="$order->payment?->status ?? 'PENDING'" :label="ucwords(strtolower($order->payment?->status ?? '—'))" /></dd></div>@if($order->payment?->reference)<div><dt>Reference</dt><dd>{{ $order->payment->reference }}</dd></div>@endif @if($order->payment?->paid_at)<div><dt>Paid at</dt><dd>{{ $order->payment->paid_at->format('d M Y, H:i') }}</dd></div>@endif</dl></section>
                <section><h2><x-admin.icon name="home" size="20" />Delivery Information</h2><dl><div><dt>Delivery address</dt><dd>{{ $order->delivery_address }}, {{ $order->delivery_township }}</dd></div><div><dt>Contact</dt><dd>{{ $order->customer_name }}<br>{{ $order->customer_phone }}</dd></div></dl></section>
            </div>
        </article>
        <aside class="order-progress" aria-label="Order progress">
            <h2><x-admin.icon name="category" size="22" />Order Progress</h2>
            @if ($terminal)
                <div class="order-progress__terminal order-progress__terminal--{{ strtolower($order->status) }}"><span class="order-progress__terminal-mark">!</span><div><strong>{{ ($order->status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_', ' ', $order->status)))) }}</strong><p>{{ $statusMessage }}</p></div></div>
            @else
                <ol class="order-progress__steps">
                    @foreach ($steps as $status => [$label, $description])
                        @php
                            $index = array_search($status, $sequence, true);
                            $isComplete = $activeIndex !== false && $index < $activeIndex;
                            $isCurrent = $status === $order->status;
                            $eventTime = null;
                            if ($status === 'PENDING') $eventTime = $order->created_at;
                            elseif ($status === 'CONFIRMED' && $order->stock_deducted_at) $eventTime = $order->stock_deducted_at;
                            elseif ($status === 'ASSIGNED' && $order->currentDeliveryAssignment?->accepted_at) $eventTime = $order->currentDeliveryAssignment->accepted_at;
                        @endphp
                        <li class="order-progress__step {{ $isComplete ? 'is-complete' : '' }} {{ $isCurrent ? 'is-current' : '' }}" style="--step-index: {{ $index }}">
                            <span class="order-progress__dot">@if($isComplete)<x-admin.icon name="check" size="14" />@else<x-admin.icon name="clock" size="14" />@endif</span>
                            <div><strong>{{ $label }}</strong>@if($eventTime)<time datetime="{{ $eventTime->toIso8601String() }}">{{ $eventTime->format('d M Y, H:i') }}</time>@elseif($isCurrent)<span>Current status</span>@else<span>Upcoming stage</span>@endif</div>
                        </li>
                    @endforeach
                </ol>
            @endif
            <p class="order-progress__message"><x-admin.icon name="help" size="18" /><span>{{ $statusMessage }}</span></p>
            @if($order->payment?->refunded_at)<p class="order-progress__refund">Refunded {{ $order->payment->refunded_at->format('d M Y, H:i') }}</p>@endif
        </aside>
    </div>
</div>
@endsection
