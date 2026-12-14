@extends('layouts.admin', ['pageTitle' => $product->name, 'breadcrumbs' => ['Farmer', 'Products', $product->name], 'sidebarPortal' => \App\Http\Controllers\PortalController::dataFor(auth()->user()), 'portalContext' => 'Farmer Portal', 'portalIsAdmin' => false])
@section('content')
<x-admin.page-heading :title="$product->name"><a class="admin-table-action" href="{{ route('farmer.products.index') }}" aria-label="Back to products" title="Back"><x-admin.icon name="chevron-left" size="20" /></a>@if(auth()->user()->canSell())<a class="admin-table-action" href="{{ route('farmer.products.edit',$product) }}" aria-label="Edit product" title="Edit"><x-admin.icon name="edit" size="20" /></a>@endif</x-admin.page-heading>
@php
    $galleryImages = $product->images->sortByDesc('is_main')->values();
    $mainImage = $galleryImages->first();
@endphp
<article class="admin-card product-detail product-detail-layout" data-product-gallery>
    <section class="product-detail-gallery" aria-label="Product images">
        @if($mainImage)
            <button type="button" class="product-detail-main" data-product-fullscreen data-dialog-open="product-image-preview" aria-label="Open image fullscreen" title="Open fullscreen preview">
                <img data-product-main-image src="{{ \Illuminate\Support\Facades\Storage::url($mainImage->path) }}" alt="{{ $product->name }}">
            </button>
            <div class="product-detail-thumbnails" aria-label="Choose product image">
                @foreach($galleryImages as $image)
                    <button type="button" class="product-detail-thumbnail" data-product-thumbnail data-image-url="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" aria-label="Show {{ $product->name }} image {{ $loop->iteration }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="{{ $product->name }} image {{ $loop->iteration }}">
                    </button>
                @endforeach
            </div>
        @else
            <x-empty-state title="No product image" message="No images are available for this product." />
        @endif
    </section>
    <section class="product-detail-information" aria-labelledby="product-information-title">
        <h2 id="product-information-title"><x-admin.icon name="product" size="22" /> Product Information</h2>
        <dl class="product-detail-fields">
            <div><dt>Product Name</dt><dd>{{ $product->name }}</dd></div>
            <div><dt>Category</dt><dd>{{ $product->category->name }}</dd></div>
            <div class="product-detail-description"><dt>Description</dt><dd>{{ $product->description }}</dd></div>
            <div class="product-detail-value"><dt>Price (MMK/kg)</dt><dd>{{ $product->price_mmk_per_kg }} MMK/kg</dd></div>
            <div class="product-detail-value"><dt>Stock (kg)</dt><dd>{{ $product->stock_kg }} kg</dd></div>
        </dl>
    </section>
</article>
@if($mainImage)
<x-modal id="product-image-preview" :title="$product->name" class="product-detail-preview">
    <img data-product-preview-image src="{{ \Illuminate\Support\Facades\Storage::url($mainImage->path) }}" alt="{{ $product->name }}">
</x-modal>
@endif
@if(auth()->user()->canSell())<x-modal id="delete-product" title="Remove Product" :description="'Remove '.$product->name.' from listings?'"><form method="POST" action="{{ route('farmer.products.destroy',$product) }}">@csrf @method('DELETE')<x-button type="submit">Remove Product</x-button><x-button type="button" variant="quiet" data-dialog-close>Cancel</x-button></form></x-modal>@endif
@endsection
