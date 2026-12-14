@extends('layouts.admin', ['pageTitle' => $product->name, 'breadcrumbs' => ['Admin', 'Catalog', 'Products', $product->name]])
@section('content')
<x-admin.page-heading :title="$product->name">
    <a class="admin-table-action" href="{{ route('admin.products.index',request()->only(['search','farmer','category','status','sort','direction','per_page','page'])) }}" aria-label="Back to products" title="Back to Products"><x-admin.icon name="chevron-left" size="20" /></a>
</x-admin.page-heading>
@php
    $galleryImages = $product->images->sortByDesc('is_main')->values();
    $mainImage = $galleryImages->first();
    $stock = str_contains((string)$product->stock_kg, '.') ? rtrim(rtrim((string)$product->stock_kg, '0'), '.') : (string)$product->stock_kg;
@endphp
<article class="admin-card product-detail product-detail-layout" data-product-gallery>
    <section class="product-detail-gallery" aria-label="Product images">
        @if($mainImage)
            <button type="button" class="product-detail-main" data-product-fullscreen data-dialog-open="admin-product-image-preview" aria-label="Open image fullscreen" title="Open fullscreen preview"><img data-product-main-image src="{{ \Illuminate\Support\Facades\Storage::url($mainImage->path) }}" alt="{{ $product->name }}"></button>
            <div class="product-detail-thumbnails" aria-label="Choose product image">@foreach($galleryImages as $image)<button type="button" class="product-detail-thumbnail" data-product-thumbnail data-image-url="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" aria-label="Show {{ $product->name }} image {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="{{ $product->name }} image {{ $loop->iteration }}"></button>@endforeach</div>
        @else
            <x-empty-state title="No product image" message="No images are available for this product." />
        @endif
    </section>
    <section class="product-detail-information" aria-labelledby="admin-product-information-title">
        <h2 id="admin-product-information-title"><x-admin.icon name="product" size="22" /> Product Information</h2>
        <dl class="product-detail-fields">
            <div><dt>Product Name</dt><dd>{{ $product->name }}</dd></div>
            <div><dt>Farmer</dt><dd>{{ $product->farmer?->full_name ?? '—' }}</dd></div>
            <div><dt>Category</dt><dd>{{ $product->category?->name ?? '—' }}</dd></div>
            <div class="product-detail-description"><dt>Description</dt><dd>{{ $product->description ?: '—' }}</dd></div>
            <div class="product-detail-value"><dt>Price (MMK/kg)</dt><dd>{{ number_format((int)$product->price_mmk_per_kg) }} MMK/kg</dd></div>
            <div class="product-detail-value"><dt>Stock (kg)</dt><dd>{{ $stock }} kg</dd></div>
        </dl>
    </section>
</article>
@if($mainImage)
    <x-modal id="admin-product-image-preview" :title="$product->name" class="product-detail-preview"><img data-product-preview-image src="{{ \Illuminate\Support\Facades\Storage::url($mainImage->path) }}" alt="{{ $product->name }}"></x-modal>
@endif
@endsection
