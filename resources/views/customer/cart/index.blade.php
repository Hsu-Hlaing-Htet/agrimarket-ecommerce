@extends('layouts.app', ['title' => 'Cart · AgriMarket'])

@section('content')
<div class="page-shell cart-page" data-cart-root>
    <header class="cart-page__heading">
        <span class="cart-page__heading-icon"><x-admin.icon name="cart" size="22" /></span>
        <div><h1>{{ __('Your cart') }}</h1><p>{{ __('Review your products before checkout.') }}</p></div>
    </header>
    <x-form-errors />
    @if (! $cartReady)
        <x-empty-state title="{{ __('Cart setup pending') }}" message="The cart database migration has not been applied yet." />
    @elseif (empty($groups))
        <x-empty-state title="{{ __('Your cart is empty') }}" message="Browse the marketplace to choose crops."><x-button :href="route('marketplace')">{{ __('Browse Products') }}</x-button></x-empty-state>
    @else
        <div class="cart-layout">
            <div class="cart-layout__items">
                @foreach ($groups as $group)
                    <section class="cart-group" aria-labelledby="cart-farmer-{{ $loop->index }}">
                        <header class="cart-group__header">
                            <div class="cart-group__farmer">
                                @if ($group['farmer'])<x-portal.avatar :user="$group['farmer']" />@endif
                                <div><h2 id="cart-farmer-{{ $loop->index }}">{{ $group['farmer']?->full_name ?? 'Farmer' }}</h2><span>{{ __('Farmer') }}</span></div>
                            </div>
                            <strong>{{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $group['subtotal']) }} MMK</strong>
                        </header>
                        <div class="cart-group__lines">
                            @foreach ($group['items'] as $line)
                                @php
                                    $item = $line['item'];
                                    $product = $line['product'];
                                    $image = \App\Support\LandingProductImages::resolve($product)['main'];
                                @endphp
                                <article class="cart-line">
                                    <div class="cart-line__product">
                                        @if ($image)<img src="{{ $image }}" alt="" loading="lazy">@else<div class="cart-line__placeholder"><x-products.image-unavailable class="product-image-unavailable--compact" /></div>@endif
                                        <div class="cart-line__description">
                                            <h3>{{ $product->name }}</h3>
                                            <p>{{ $product->category?->name ?? 'Category unavailable' }}</p>
                                            <span>{{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', explode('.', (string) $product->price_mmk_per_kg)[0]) }} MMK/kg</span>
                                            <form method="POST" action="{{ route('customer.cart.update', $item) }}" class="cart-line__quantity" data-cart-quantity-form>
                                                @csrf @method('PATCH')
                                                <input name="quantity_kg" type="hidden" value="{{ $item->quantity_kg }}">
                                                <button type="button" data-cart-step="-25" aria-label="{{ __('Decrease :product by 0.25 kg', ['product' => $product->name]) }}" @disabled(bccomp((string) $item->quantity_kg, '0.25', 2) <= 0)>−</button>
                                                <output aria-live="polite">{{ str_contains((string) $item->quantity_kg, '.') ? rtrim(rtrim((string) $item->quantity_kg, '0'), '.') : $item->quantity_kg }} kg</output>
                                                <button type="button" data-cart-step="25" aria-label="{{ __('Increase :product by 0.25 kg', ['product' => $product->name]) }}" @disabled(bccomp(bcadd((string) $item->quantity_kg, '0.25', 2), $line['available'], 2) > 0)>+</button>
                                            </form>
                                            @if (bccomp((string) $item->quantity_kg, $line['available'], 2) > 0)<span class="field-error">{{ __('Unavailable at this quantity. Adjust or remove this item.') }}</span>@endif
                                        </div>
                                    </div>
                                    <div class="cart-line__aside">
                                        <strong>{{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $line['lineSubtotal']) }} MMK</strong>
                                        <form method="POST" action="{{ route('customer.cart.destroy', $item) }}" data-cart-remove-form>@csrf @method('DELETE')<button type="submit" class="cart-line__remove" aria-label="{{ __('Remove :product', ['product' => $product->name]) }}" title="{{ __('Remove') }}"><x-admin.icon name="trash" size="18" /></button></form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
            <aside class="cart-summary" aria-label="{{ __('Order summary') }}">
                <h2>{{ __('Order summary') }}</h2>
                @foreach ($groups as $group)
                    <div class="cart-summary__farmer"><span>{{ $group['farmer']?->full_name ?? 'Farmer' }}</span><strong>{{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $group['subtotal']) }} MMK</strong></div>
                    @if ($group['farmer'])<a class="button button--primary cart-summary__checkout" href="{{ route('customer.checkout.create', $group['farmer']) }}">Checkout with {{ $group['farmer']->full_name }}</a>@endif
                @endforeach
                <div class="cart-summary__total"><span>{{ __('Cart subtotal') }}</span><strong>{{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $total) }} MMK</strong></div>
            </aside>
        </div>
    @endif
    <p class="cart-page__error" data-cart-error role="alert" hidden></p>
</div>
@endsection
