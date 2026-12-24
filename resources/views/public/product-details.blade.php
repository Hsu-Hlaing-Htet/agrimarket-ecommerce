@extends('layouts.app', ['title' => $product->name.' · AgriMarket'])
@section('content')
<div class="page-shell public-product-detail">
    <x-back-button :href="route('marketplace')" />
    <div class="public-product-detail__layout">
        <div class="public-product-detail__image" data-product-image-frame>
            @php
                $photo = \App\Support\LandingProductImages::resolve($product)['main'];
            @endphp
            @if($photo)
                <x-products.image-unavailable class="market-product-card__placeholder" hidden data-product-image-fallback />
            @else
                <x-products.image-unavailable class="market-product-card__placeholder" data-product-image-fallback />
            @endif
            @if($photo)<img src="{{ $photo }}" alt="{{ $product->name }}" width="640" height="480" data-product-image>@endif
        </div>
        <section class="public-product-detail__information">
            <p class="eyebrow">{{ $product->category->name }}</p>
            <h1>{{ $product->name }}</h1>
            <x-products.rating :product="$product" />
            <x-products.favourite-toggle :product="$product" />
            <p>{{ $product->farmer->farmerProfile?->farm_name ?: $product->farmer->full_name }}</p>
            <p class="public-product-detail__description">{{ $product->description }}</p>
            <strong class="market-product-card__price">{{ number_format((int)$product->price_mmk_per_kg) }} <span>{{ __('MMK/kg') }}</span></strong>
            @php
                $available = bcsub((string)$product->stock_kg,(string)($product->reserved_kg ?? '0'),2);
                $outOfStock = bccomp($available,'0',2)<=0;
                $lowStock = !$outOfStock && bccomp($available,'10',2)<0;
            @endphp
            <p class="market-product-card__stock {{ $outOfStock ? 'is-out' : ($lowStock ? 'is-low' : 'is-in') }}"><span aria-hidden="true"></span>{{ $outOfStock ? 'Out of Stock' : ($lowStock ? 'Low Stock' : 'In Stock') }}</p>
            <x-products.cart-action :product="$product" :cart-ready="$cartReady" :available="$available" />
        </section>
    </div>
    <x-products.public-reviews :product="$product" :reviews="$reviews" :distribution="$ratingDistribution" />
</div>
@endsection
