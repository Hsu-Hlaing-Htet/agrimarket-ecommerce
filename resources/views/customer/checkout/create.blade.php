@extends('layouts.app', ['title' => 'Checkout · AgriMarket'])

@section('content')
<div class="page-shell cart-page checkout-page">
    <header class="cart-page__heading">
        <span class="cart-page__heading-icon"><x-admin.icon name="order" size="22" /></span>
        <div><h1>{{ __('Checkout') }}</h1><p>{{ __('Review this farmer\'s items and your registered delivery details.') }}</p></div>
    </header>
    <x-form-errors />
    <ol class="checkout-steps" aria-label="{{ __('Checkout progress') }}" data-checkout-steps>
        <li class="is-current" data-checkout-step="review"><span>1</span><strong>{{ __('Order Review') }}</strong></li>
        <li data-checkout-step="payment"><span>2</span><strong>{{ __('Payment') }}</strong></li>
        <li data-checkout-step="confirmation"><span>3</span><strong>{{ __('Confirmation') }}</strong></li>
    </ol>
    <form method="POST" action="{{ route('customer.checkout.store', $farmer) }}" data-checkout-form>
        @csrf
        <input type="hidden" name="checkout_token" value="{{ $token }}">
        <input type="hidden" name="quote_signature" value="{{ $quote['signature'] }}">
        <div class="cart-layout checkout-layout">
            <div class="cart-layout__items">
                <div class="checkout-panel" data-checkout-panel="review">
                <section class="cart-group" aria-labelledby="checkout-farmer">
                    <header class="cart-group__header"><div class="cart-group__farmer"><x-portal.avatar :user="$farmer" /><div><h2 id="checkout-farmer">{{ $farmer->full_name }}</h2><span>Farmer · {{ count($quote['lines']) }} products</span></div></div></header>
                    <div class="cart-group__lines">
                        @foreach ($quote['lines'] as $line)
                            @php
                                $product = $line['product'];
                                $image = \App\Support\LandingProductImages::resolve($product)['main'];
                            @endphp
                            <article class="cart-line">
                                <div class="cart-line__product">
                                    @if ($image)<img src="{{ $image }}" alt="" loading="lazy">@else<div class="cart-line__placeholder"><x-products.image-unavailable class="product-image-unavailable--compact" /></div>@endif
                                    <div class="cart-line__description"><h3>{{ $product->name }}</h3><p>{{ $product->category?->name ?? 'Category' }}</p><span>{{ number_format((int) $line['price']) }} MMK/kg · {{ rtrim(rtrim($line['quantity'], '0'), '.') }} kg</span></div>
                                </div>
                                <strong class="checkout-line__subtotal">{{ number_format((int) $line['subtotal']) }} MMK</strong>
                            </article>
                        @endforeach
                    </div>
                </section>
                <section class="checkout-section" aria-labelledby="delivery-details"><h2 id="delivery-details">{{ __('Delivery details') }}</h2><div class="checkout-section__grid"><div><span>{{ __('Registered address') }}</span><strong>{{ auth()->user()->address }}</strong><small>{{ auth()->user()->township }}, Yangon</small></div><div><span>{{ __('Contact') }}</span><strong>{{ auth()->user()->full_name }}</strong><small>{{ auth()->user()->phone }}</small></div></div><a href="{{ route('account.edit') }}">{{ __('Edit registered address') }}</a></section>
                </div>
                <div class="checkout-panel" data-checkout-panel="payment" hidden>
                    <section class="checkout-section" aria-labelledby="payment-method"><h2 id="payment-method">{{ __('Payment method') }}</h2><div class="checkout-payment-options"><label><input type="radio" name="payment_method" value="COD" @checked(old('payment_method', 'COD') === 'COD')><span><strong>{{ __('Cash on Delivery (COD)') }}</strong><small>{{ __('Pay after receiving your goods.') }}</small></span></label><label><input type="radio" name="payment_method" value="MOCK_ONLINE" @checked(old('payment_method') === 'MOCK_ONLINE')><span><strong>{{ __('Online Payment') }}</strong><small>{{ __('Simulated and completed during checkout.') }}</small></span></label></div><p class="checkout-payment-notice">{{ __('Online Payment is simulated. No real charge is made until a payment gateway is integrated.') }}</p></section>
                </div>
            </div>
            <aside class="cart-summary checkout-summary" aria-label="{{ __('Order summary') }}">
                <h2>{{ __('Order summary') }}</h2>
                <div class="cart-summary__farmer"><span>{{ __('Product subtotal') }}</span><strong>{{ number_format((int) $quote['subtotal']) }} MMK</strong></div>
                <div class="cart-summary__farmer"><span>{{ __('Delivery fee') }}</span><strong>{{ number_format((int) $quote['fee']) }} MMK</strong></div>
                <div class="cart-summary__total"><span>{{ __('Total payable') }}</span><strong>{{ number_format((int) $quote['total']) }} MMK</strong></div>
                <div class="checkout-summary__review-actions" data-checkout-summary-actions="review"><x-back-button :href="route('customer.cart.index')" /><button class="button button--primary" type="button" data-checkout-continue>{{ __('Continue') }}</button></div>
                <div class="checkout-summary__payment-actions" data-checkout-summary-actions="payment" hidden><x-back-button data-checkout-back /><button class="button button--primary checkout-summary__submit" type="submit">{{ __('Place order') }}</button></div>
                <p>{{ __('One order and one payment for this farmer.') }}</p>
            </aside>
        </div>
    </form>
</div>
@endsection
