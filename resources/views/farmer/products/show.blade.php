@extends('layouts.admin', ['pageTitle' => $product->name, 'breadcrumbs' => ['Farmer', 'Products', $product->name], 'sidebarPortal' => \App\Http\Controllers\PortalController::dataFor(auth()->user()), 'portalContext' => 'Farmer Portal', 'portalIsAdmin' => false])
@section('content')
<x-back-button :href="route('farmer.products.index', request()->only(['search', 'category', 'status', 'sort', 'direction', 'page']))" />
<x-admin.page-heading :title="$product->name">@if(auth()->user()->canSell())<a class="admin-table-action" href="{{ route('farmer.products.edit',$product) }}" aria-label="{{ __('Edit product') }}" title="{{ __('Edit') }}"><x-admin.icon name="edit" size="20" /></a>@endif</x-admin.page-heading>
@php
    $galleryImages = \App\Support\LandingProductImages::resolve($product)['gallery'];
    $mainImage = $galleryImages->first();
@endphp
<article class="admin-card product-detail product-detail-layout" data-product-gallery>
    <section class="product-detail-gallery" aria-label="{{ __('Product images') }}">
        @if($mainImage)
            <button type="button" class="product-detail-main" data-product-fullscreen data-dialog-open="product-image-preview" aria-label="{{ __('Open image fullscreen') }}" title="{{ __('Open fullscreen preview') }}">
                <img data-product-main-image src="{{ $mainImage }}" alt="{{ $product->name }}">
            </button>
            <div class="product-detail-thumbnails" aria-label="{{ __('Choose product image') }}">
                @foreach($galleryImages as $image)
                    <button type="button" class="product-detail-thumbnail" data-product-thumbnail data-image-url="{{ $image }}" aria-label="{{ __('Show :product image :number', ['product' => $product->name, 'number' => $loop->iteration]) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        <img src="{{ $image }}" alt="{{ $product->name }} image {{ $loop->iteration }}">
                    </button>
                @endforeach
            </div>
        @else
            <div class="product-detail-main product-detail-main--unavailable"><x-products.image-unavailable /></div>
        @endif
    </section>
    <section class="product-detail-information" aria-labelledby="product-information-title">
        <h2 id="product-information-title" class="admin-section-heading"><x-admin.icon name="product" size="22" /> {{ __('Product Information') }}</h2>
        <x-products.rating :product="$product" />
        <dl class="product-detail-fields">
            <div><dt>{{ __('Product Name') }}</dt><dd>{{ $product->name }}</dd></div>
            <div><dt>{{ __('Category') }}</dt><dd>{{ $product->category->name }}</dd></div>
            <div class="product-detail-description"><dt>{{ __('Description') }}</dt><dd>{{ $product->description }}</dd></div>
            <div class="product-detail-value"><dt>{{ __('Price (MMK/kg)') }}</dt><dd>{{ number_format((int) $product->price_mmk_per_kg) }} MMK/kg</dd></div>
            <div class="product-detail-value"><dt>{{ __('Stock (kg)') }}</dt><dd>{{ rtrim(rtrim((string) $product->stock_kg, '0'), '.') ?: '0' }} kg</dd></div>
        </dl>
    </section>
</article>
<x-products.review-list :reviews="$reviews" :show-hidden="true" />
@if($mainImage)
<x-modal id="product-image-preview" :title="$product->name" class="product-detail-preview">
    <img data-product-preview-image src="{{ $mainImage }}" alt="{{ $product->name }}">
</x-modal>
@endif
@if(auth()->user()->canSell())<x-modal id="delete-product" title="{{ __('Remove Product') }}" :description="'Remove '.$product->name.' from listings?'"><form method="POST" action="{{ route('farmer.products.destroy',$product) }}">@csrf @method('DELETE')<x-button type="submit">{{ __('Remove Product') }}</x-button><x-button type="button" variant="quiet" data-dialog-close>{{ __('Cancel') }}</x-button></form></x-modal>@endif
@endsection
