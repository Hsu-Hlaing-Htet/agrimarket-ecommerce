@extends('layouts.app', ['title' => 'Order Details · AgriMarket'])

@section('content')

<div class="page-shell cart-page order-detail-page">
    @if (session()->has('order_placed_id') && (int) session('order_placed_id') === $order->id)
        <x-modal id="order-placed-confirmation" title="{{ __('Order confirmation') }}" class="order-ticket-modal" :open-on-load="true">
            <x-customer.order-ticket :order="$order" variant="placed" :in-modal="true" />
        </x-modal>
    @endif
    <header class="order-detail__heading">
        <div class="order-detail__title-wrap">
            <x-back-button :href="route('customer.orders.index')" />
            <h1>{{ __('Order Details') }}</h1>
        </div>
        <div class="order-detail__heading-actions">
            @if($order->status === 'PENDING')<x-button type="button" variant="quiet" data-dialog-open="cancel-customer-order">{{ __('Cancel Order') }}</x-button>@endif
            <x-admin.status-badge :status="$order->status" :label="($order->status === 'READY_FOR_PICKUP' ? 'Ready' : ucwords(strtolower(str_replace('_', ' ', $order->status))))" />
        </div>
    </header>
    @error('order')<p class="field-error" role="alert">{{ $message }}</p>@enderror
    @error('payment')<p class="field-error" role="alert">{{ $message }}</p>@enderror
    @if($order->status === 'PENDING')
        <x-modal id="cancel-customer-order" title="{{ __('Cancel Order') }}" description="{{ __('Cancel this order before farmer acceptance?') }}">
            <form method="POST" action="{{ route('customer.orders.cancel', $order) }}">@csrf @method('PATCH')
                <div class="form-actions"><x-button type="button" variant="quiet" data-dialog-close>{{ __('Keep Order') }}</x-button><x-button type="submit">{{ __('Cancel Order') }}</x-button></div>
            </form>
        </x-modal>
    @endif
    <div class="order-detail__layout">
        <article class="order-receipt">
            <header class="order-receipt__heading"><span class="order-receipt__icon"><x-admin.icon name="cart" size="23" /></span><div><h2>Order #{{ $order->id }}</h2><time datetime="{{ $order->created_at->toIso8601String() }}">Placed on {{ $order->created_at->format('d M Y, H:i') }}</time></div></header>
            <section class="order-receipt__section order-receipt__farmer"><h2><x-admin.icon name="farmer" size="21" />{{ __('Farmer') }}</h2><div class="order-receipt__farmer-info"><x-portal.avatar :user="$order->farmer" /><div><strong>{{ $order->farmer_name }}</strong><span>{{ $order->farmer_phone }}</span><span class="order-receipt__address"><x-admin.icon name="home" size="16" />{{ $order->pickup_address }}, {{ $order->pickup_township }}</span></div></div></section>
            <section class="order-receipt__section"><h2><x-admin.icon name="product" size="21" />{{ __('Ordered Products') }}</h2><div class="order-detail__items">
                @foreach ($order->items as $item)
                    @php
                        $image = $item->product ? \App\Support\LandingProductImages::resolve($item->product)['main'] : null;
                    @endphp
                    <article class="order-detail__item">
                        @if ($image)<img src="{{ $image }}" alt="{{ $item->product_name }}" loading="lazy">@else<div class="cart-line__placeholder"><x-products.image-unavailable class="product-image-unavailable--compact" /></div>@endif
                        <div><h3>{{ $item->product_name }}</h3><p>{{ number_format((int) $item->unit_price_mmk_per_kg) }} MMK/kg · {{ rtrim(rtrim((string) $item->quantity_kg, '0'), '.') }} kg</p></div>
                        <strong>× {{ rtrim(rtrim((string) $item->quantity_kg, '0'), '.') }} <span>{{ number_format((int) $item->subtotal_mmk) }} MMK</span></strong>
                    </article>
                @endforeach
            </div>
                <div class="order-detail__totals"><div><span>{{ __('Subtotal') }}</span><strong>{{ number_format((int) $order->subtotal_mmk) }} MMK</strong></div><div><span>{{ __('Delivery fee') }}</span><strong>{{ number_format((int) $order->delivery_fee_mmk) }} MMK</strong></div><div class="order-detail__grand-total"><span>{{ __('Total Amount') }}</span><strong>{{ number_format((int) $order->total_mmk) }} MMK</strong></div></div>
            </section>
            @if($order->status === 'DELIVERED')
                <section class="order-receipt__section order-reviews" aria-labelledby="order-reviews-title">
                    <h2 id="order-reviews-title"><x-admin.icon name="star" size="21" />{{ __('Product Reviews') }}</h2>
                    @foreach($order->items as $item)
                        @php
                            $review = $item->review;
                            $reviewingThisItem = (string) old('review_item_id') === (string) $item->id;
                        @endphp
                        <div class="order-reviews__item">
                            <strong>{{ $item->product_name }}</strong>
                            @if($review)<div class="order-reviews__saved"><x-feedback.rating :value="$review->rating" /><p>{{ $review->comment }}</p></div>@endif
                            <details class="order-reviews__details" @if($reviewingThisItem) open @endif>
                                <summary><span>{{ $review ? 'Edit Review' : 'Write a Review' }}</span><x-admin.icon name="chevron-down" size="16" /></summary>
                                <form method="POST" action="{{ $review ? route('customer.orders.reviews.update', [$order, $item]) : route('customer.orders.reviews.store', [$order, $item]) }}">
                                    @csrf
                                    @if($review) @method('PUT') @endif
                                    <input type="hidden" name="review_item_id" value="{{ $item->id }}">
                                    <x-feedback.rating-input legend="{{ __('Your rating') }}" :aria-label="'Rate '.$item->product_name" :value="$reviewingThisItem ? old('rating') : $review?->rating" :error="$reviewingThisItem ? $errors->first('rating') : null" />
                                    <div class="form-field">
                                        <label for="review-comment-{{ $item->id }}">{{ __('Your review') }}</label>
                                        <textarea id="review-comment-{{ $item->id }}" name="comment" rows="4" required minlength="3" maxlength="5000" placeholder="{{ __('Share your experience with this product') }}" @if($reviewingThisItem && $errors->has('comment')) aria-invalid="true" @endif>{{ $reviewingThisItem ? old('comment') : $review?->comment }}</textarea>
                                        @if($reviewingThisItem)
                                            @error('comment')<p class="field-error">{{ $message }}</p>@enderror
                                        @endif
                                    </div>
                                    @if($reviewingThisItem)
                                        @error('review')<p class="field-error">{{ $message }}</p>@enderror
                                    @endif
                                    <div class="order-reviews__actions"><x-button type="submit">{{ $review ? 'Save Review' : 'Submit Review' }}</x-button></div>
                                </form>
                            </details>
                        </div>
                    @endforeach
                </section>
            @endif
            <div class="order-receipt__bottom">
                <section><h2><x-admin.icon name="payment" size="20" />{{ __('Payment Information') }}</h2><dl><div><dt>{{ __('Payment method') }}</dt><dd>{{ __($order->payment_method === 'COD' ? 'Cash on Delivery (COD)' : 'Online Payment') }}</dd></div><div><dt>{{ __('Payment status') }}</dt><dd><x-admin.status-badge :status="$order->payment?->status ?? 'PENDING'" :label="ucwords(strtolower($order->payment?->status ?? '—'))" /></dd></div>@if($order->payment?->reference)<div><dt>{{ __('Reference') }}</dt><dd>{{ $order->payment->reference }}</dd></div>@endif @if($order->payment?->paid_at)<div><dt>{{ __('Paid at') }}</dt><dd>{{ $order->payment->paid_at->format('d M Y, H:i') }}</dd></div>@endif @if($order->payment?->status === 'REFUNDED' && $order->payment->refunded_at)<div><dt>{{ __('Simulated refund') }}</dt><dd>{{ number_format((int) $order->payment->amount_mmk) }} MMK</dd></div><div><dt>{{ __('Refunded at') }}</dt><dd>{{ $order->payment->refunded_at->format('d M Y, H:i') }}</dd></div>@endif @if($order->cancellation_reason && $order->payment?->status !== 'REFUNDED')<div><dt>{{ __('Reason') }}</dt><dd>{{ __($order->cancellation_reason) }}</dd></div>@endif @if($order->payment?->status === 'REFUNDED')<div><dt>{{ __('Refund Reason') }}</dt><dd>{{ $order->status === 'REJECTED' ? __('Farmer rejected the order before acceptance.') : __($order->cancellation_reason ?: '—') }}</dd></div>@endif</dl></section>
                <section><h2><x-admin.icon name="home" size="20" />{{ __('Delivery Information') }}</h2><dl><div><dt>{{ __('Delivery address') }}</dt><dd>{{ $order->delivery_address }}, {{ $order->delivery_township }}</dd></div><div><dt>{{ __('Contact') }}</dt><dd>{{ $order->customer_name }}<br>{{ $order->customer_phone }}</dd></div></dl></section>
            </div>
        </article>
        <x-order-progress-timeline :order="$order" />
    </div>
</div>
@endsection
