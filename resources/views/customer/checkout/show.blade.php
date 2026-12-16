@extends('layouts.app', ['title' => 'Order Details · AgriMarket'])

@section('content')

<div class="page-shell cart-page order-detail-page">
    @if (session()->has('success') && $order->status === 'PENDING')
        <x-customer.order-ticket :order="$order" variant="placed" class="order-detail__confirmation" />
    @endif
    <header class="order-detail__heading">
        <div class="order-detail__title-wrap">
            <x-back-button :href="route('customer.orders.index')" />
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
        <x-order-progress-timeline :order="$order" />
    </div>
</div>
@endsection
