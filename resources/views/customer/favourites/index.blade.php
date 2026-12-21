@extends('layouts.app', ['title' => 'Favorites · AgriMarket'])
@section('content')
<div class="page-shell favourites-page" data-ajax-listing="{{ route('customer.favourites.index') }}">
    <div data-ajax-part="results">
        <header class="favourites-page__heading">
            <h1>{{ __('My Favorites') }}</h1>
            @if($favourites->total() > 0)
                <span data-favourites-count data-count="{{ $favourites->total() }}" aria-live="polite">{{ number_format($favourites->total()) }} saved {{ $favourites->total() === 1 ? 'product' : 'products' }}</span>
            @endif
        </header>
    @if($favourites->isEmpty())
        <x-empty-state class="favourites-page__empty" title="No favorites yet" message="Save products you like and find them here.">
            <x-slot:icon><x-admin.icon name="heart" size="30" /></x-slot:icon>
            <x-button variant="quiet" class="favourites-page__explore" :href="route('marketplace')">{{ __('Explore Products') }}</x-button>
        </x-empty-state>
    @else
        <div class="market-product-grid" data-favourites-list>
            @foreach($favourites as $favourite)<x-products.card :product="$favourite->product" :cart-ready="$cartReady" />@endforeach
        </div>
    @endif
        @if($favourites->hasPages())
            <div data-ajax-pagination><x-admin.pagination :paginator="$favourites" /></div>
        @endif
    </div>
</div>
@endsection
