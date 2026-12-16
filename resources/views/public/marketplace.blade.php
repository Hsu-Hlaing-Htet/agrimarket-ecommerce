@extends('layouts.app', ['title' => 'Marketplace · AgriMarket'])
@section('content')
<x-public-page title="Marketplace" eyebrow="Shop crops" intro="Browse crops from verified farmers. Prices are per kilogram.">
    @if(!$products || $products->isEmpty())
        <x-empty-state title="No products to show" message="Eligible crop listings will appear here when available." />
    @else
        <div class="market-product-grid">@foreach($products as $product)<x-products.card :product="$product" :cart-ready="$cartReady" />@endforeach</div>
        {{ $products->links() }}
    @endif
</x-public-page>
@endsection
