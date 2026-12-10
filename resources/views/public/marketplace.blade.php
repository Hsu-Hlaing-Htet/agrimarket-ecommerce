@extends('layouts.app', ['title' => 'Marketplace · AgriMarket'])

@section('content')
    <x-public-page title="Marketplace" eyebrow="Shop crops" intro="Browse crop products by category, availability and price per kilogram." status="The catalogue is not available yet. Products will appear here from the database after Product Management is implemented.">
        <div class="filter-placeholder"><div class="form-field"><label for="market-search">Search products</label><input id="market-search" type="search" disabled placeholder="Search becomes available with the marketplace module"></div><div class="form-field"><label for="category-filter">Category</label><select id="category-filter" disabled><option>Categories not available yet</option></select></div></div>
        <x-empty-state icon="⌕" title="No products to show" message="There are no published listings yet. This page will use approved categories, active products, real images, availability and current MMK/kg prices." />
    </x-public-page>
@endsection
