@extends('layouts.admin', ['pageTitle' => $product->name, 'breadcrumbs' => ['Admin', 'Catalog', 'Products', $product->name]])
@section('content')
<x-back-button :href="route('admin.products.index', request()->only(['search','farmer','category','status','sort','direction','per_page','page']))" />
<x-admin.page-heading :title="$product->name" />
@php
    $galleryImages = \App\Support\LandingProductImages::resolve($product)['gallery'];
    $mainImage = $galleryImages->first();
    $stock = str_contains((string)$product->stock_kg, '.') ? rtrim(rtrim((string)$product->stock_kg, '0'), '.') : (string)$product->stock_kg;
@endphp
<article class="admin-card product-detail product-detail-layout" data-product-gallery>
    <section class="product-detail-gallery" aria-label="{{ __('Product images') }}">
        @if($mainImage)
            <button type="button" class="product-detail-main" data-product-fullscreen data-dialog-open="admin-product-image-preview" aria-label="{{ __('Open image fullscreen') }}" title="{{ __('Open fullscreen preview') }}"><img data-product-main-image src="{{ $mainImage }}" alt="{{ $product->name }}"></button>
            <div class="product-detail-thumbnails" aria-label="{{ __('Choose product image') }}">@foreach($galleryImages as $image)<button type="button" class="product-detail-thumbnail" data-product-thumbnail data-image-url="{{ $image }}" aria-label="{{ __('Show :product image :number', ['product' => $product->name, 'number' => $loop->iteration]) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><img src="{{ $image }}" alt="{{ __(':product image :number', ['product' => $product->name, 'number' => $loop->iteration]) }}"></button>@endforeach</div>
        @else
            <div class="product-detail-main product-detail-main--unavailable"><x-products.image-unavailable /></div>
        @endif
    </section>
    <section class="product-detail-information" aria-labelledby="admin-product-information-title">
        <h2 id="admin-product-information-title"><x-admin.icon name="product" size="22" /> {{ __('Product Information') }}</h2>
        <x-products.rating :product="$product" />
        <dl class="product-detail-fields">
            <div><dt>{{ __('Product Name') }}</dt><dd>{{ $product->name }}</dd></div>
            <div><dt>{{ __('Farmer') }}</dt><dd>{{ $product->farmer?->full_name ?? '—' }}</dd></div>
            <div><dt>{{ __('Category') }}</dt><dd>{{ $product->category?->name ?? '—' }}</dd></div>
            <div class="product-detail-description"><dt>{{ __('Description') }}</dt><dd>{{ $product->description ?: '—' }}</dd></div>
            <div class="product-detail-value"><dt>{{ __('Price (MMK/kg)') }}</dt><dd>{{ number_format((int)$product->price_mmk_per_kg) }} MMK/kg</dd></div>
            <div class="product-detail-value"><dt>{{ __('Stock (kg)') }}</dt><dd>{{ $stock }} kg</dd></div>
        </dl>
    </section>
</article>
<x-products.review-list :reviews="$reviews" :show-hidden="true" />
@if($mainImage)
    <x-modal id="admin-product-image-preview" :title="$product->name" class="product-detail-preview"><img data-product-preview-image src="{{ $mainImage }}" alt="{{ $product->name }}"></x-modal>
@endif
@endsection
