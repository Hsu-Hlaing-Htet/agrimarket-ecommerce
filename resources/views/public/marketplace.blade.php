@extends('layouts.app', ['title' => 'Marketplace · AgriMarket'])

@section('content')
<x-public-page title="Marketplace" eyebrow="Shop crops" intro="Browse available crops from verified farmers.">
    @if (! $products || $products->isEmpty())
        <x-empty-state title="No products to show" message="Eligible crop listings will appear here when available." />
    @else
        <div class="market-product-grid">
            @foreach ($products as $product)
                @php($image = $product->images->firstWhere('is_main', true) ?? $product->images->first())
                <article class="market-product-card">
                    @if($image)<img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="{{ $product->name }}" loading="lazy">@else<div class="market-product-card__placeholder"><x-admin.icon name="product" size="32" /></div>@endif
                    <div class="market-product-card__content">
                        <p>{{ $product->category->name }} · {{ $product->farmer->full_name }}</p>
                        <h2>{{ $product->name }}</h2>
                        <p>{{ $product->description }}</p>
                        <strong>{{ preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', explode('.', (string) $product->price_mmk_per_kg)[0]) }} MMK/kg</strong>
                        @auth
                            @if(auth()->user()->hasRole('CUSTOMER'))
                                @if($cartReady)
                                <form method="POST" action="{{ route('customer.cart.store', $product) }}" class="market-product-card__form">
                                    @csrf
                                    <label for="product-quantity-{{ $product->id }}">Quantity (kg)</label>
                                    <input id="product-quantity-{{ $product->id }}" name="quantity_kg" type="text" inputmode="decimal" value="0.25" pattern="(?:0|[1-9][0-9]{0,9})(?:\.(?:00|25|50|75))?" required>
                                    <x-button type="submit">Add to Cart</x-button>
                                </form>
                                @else<span class="field-hint">Cart setup pending.</span>@endif
                            @endif
                        @else
                            <a class="button button--quiet" href="{{ route('login') }}">Sign in to add to cart</a>
                        @endauth
                    </div>
                </article>
            @endforeach
        </div>
        {{ $products->links() }}
    @endif
</x-public-page>
@endsection
