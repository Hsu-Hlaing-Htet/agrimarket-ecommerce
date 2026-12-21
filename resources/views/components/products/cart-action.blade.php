@props(['product', 'cartReady' => false, 'available'])
@php
    $outOfStock = bccomp((string)$available, '0', 2) <= 0;
    $belowMinimum = !$outOfStock && bccomp((string)$available, '0.25', 2) < 0;
    $customer = auth()->user()?->hasRole(\App\Models\User::ROLE_CUSTOMER) ?? false;
@endphp
<div class="market-product-card__action">
    @if($outOfStock || $belowMinimum)
        <x-button type="button" class="market-product-card__button" disabled><x-admin.icon name="cart" size="17" />{{ $outOfStock ? 'Out of Stock' : 'Below 0.25 kg' }}</x-button>
    @elseif($customer && $cartReady)
        <form method="POST" action="{{ route('customer.cart.store', $product) }}" data-product-cart-form>
            @csrf
            <input name="quantity_kg" type="hidden" value="0.25">
            <x-button type="submit" class="market-product-card__button" data-product-cart-button>
                <span data-cart-button-idle><x-admin.icon name="cart" size="17" />{{ __('Add to Cart') }}</span>
                <span data-cart-button-adding hidden><span class="market-product-card__spinner" aria-hidden="true"></span>{{ __('Adding...') }}</span>
                <span data-cart-button-added hidden><x-admin.icon name="check" size="17" />{{ __('Added to Cart') }}</span>
            </x-button>
            <p class="market-product-card__quantity">{{ __('Adds 0.25 kg') }}</p>
            <span class="sr-only" role="status" aria-live="polite" data-product-cart-status></span>
            <p class="field-error market-product-card__error" role="alert" data-product-cart-error hidden></p>
        </form>
    @elseif(!auth()->check())
        <x-button :href="route('login')" variant="quiet" class="market-product-card__button"><x-admin.icon name="cart" size="17" />{{ __('Sign in to add') }}</x-button>
    @else
        <x-button type="button" variant="quiet" class="market-product-card__button" disabled>{{ $customer ? 'Cart unavailable' : 'Customers only' }}</x-button>
    @endif
</div>
