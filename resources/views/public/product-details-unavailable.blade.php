@extends('layouts.app', ['title' => 'Product Details · AgriMarket'])

@section('content')
    <x-public-page title="Product details" eyebrow="Marketplace" status="Product details are not connected to the product database yet.">
        <div class="empty-state"><span class="empty-state__icon" aria-hidden="true">⌕</span><h2>This product is not available</h2><p>No product information is fabricated here. When Product Management is implemented, this page will display the actual product, farmer, price, stock and images.</p><x-back-button :href="route('marketplace')" /></div>
    </x-public-page>
@endsection
