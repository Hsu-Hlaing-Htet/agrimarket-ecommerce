@extends('layouts.app', ['title' => 'Shop · AgriMarket'])
@section('content')
<div class="page-shell shop-page" data-shop-page data-ajax-listing="{{ route('marketplace') }}">
    <header class="shop-page__header"><div><h1>{{ __('Explore Local Harvests.') }}</h1><p>{{ __('Discover crops directly from local farmers.') }}</p></div><img src="{{ asset('images/landing/farmer-harvest.webp') }}" alt="{{ __('Illustrative farmer holding freshly harvested crops') }}" width="1536" height="1024"></header>
    <form class="shop-page__search" action="{{ route('marketplace') }}" method="get" role="search" data-ajax-part="search">
        <label class="sr-only" for="shop-search">{{ __('Search products') }}</label>
        <div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="shop-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('Search crops, categories or farmers...') }}" maxlength="100"></div>
        @foreach(request()->except(['search','page']) as $key=>$value)@if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@elseif(is_array($value))@foreach($value as $item)<input type="hidden" name="{{ $key }}[]" value="{{ $item }}">@endforeach @endif @endforeach
        @if(request('search'))<x-button variant="quiet" :href="route('marketplace', request()->except(['search','page']))" aria-label="{{ __('Clear search') }}" title="{{ __('Clear search') }}" data-ajax-link><x-admin.icon name="refresh" size="18" /></x-button>@endif
        <x-button type="submit">{{ __('Search') }}</x-button>
    </form>
    <button class="shop-page__mobile-filter button button--quiet" type="button" data-shop-open aria-controls="shop-filters" aria-expanded="false"><x-admin.icon name="filter" size="18" /> Filters @if($categoryIds || count(array_filter(collect($filters)->only(['farmer','min_price','max_price','in_stock'])->all())))<span>•</span>@endif</button>
    <div class="shop-page__layout"><div class="shop-page__scrim" data-shop-close hidden></div><aside class="shop-page__sidebar" id="shop-filters" aria-label="{{ __('Product filters') }}"><div class="shop-page__sidebar-head"><h2>{{ __('Filters') }}</h2><button type="button" data-shop-close aria-label="{{ __('Close filters') }}">×</button></div>
        <form action="{{ route('marketplace') }}" method="get" id="shop-filter-form" data-ajax-part="filters">
            <input type="hidden" name="search" value="{{ $filters['search'] ?? '' }}"><input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'newest' }}">
            <fieldset><legend>{{ __('Categories') }}</legend>@foreach($categories as $category)<label class="shop-page__checkbox"><input type="checkbox" name="categories[]" value="{{ $category->id }}" @checked(in_array($category->id, $categoryIds))><span>{{ $category->name }}</span></label>@endforeach</fieldset>
            <fieldset><legend>{{ __('Price (MMK/kg)') }}</legend><div class="shop-page__price"><label class="form-field" for="shop-min-price">{{ __('Min') }}<input id="shop-min-price" type="number" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="0.00"></label><label class="form-field" for="shop-max-price">{{ __('Max') }}<input id="shop-max-price" type="number" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="0.00"></label></div></fieldset>
            <fieldset><legend>{{ __('Availability') }}</legend><label class="shop-page__checkbox"><input type="checkbox" name="in_stock" value="1" @checked($filters['in_stock'] ?? false)> {{ __('In Stock') }}</label></fieldset>
            <div class="admin-table-toolbar shop-page__filter-actions">
                <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="{{ __('Apply filters') }}" aria-label="{{ __('Apply filters') }}"><x-admin.icon name="filter" size="18" /></x-button>
                <x-button variant="quiet" class="admin-toolbar-icon" :href="route('marketplace')" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}" data-ajax-link><x-admin.icon name="refresh" size="18" /></x-button>
            </div>
        </form>
    </aside>
    <div class="shop-page__results" data-ajax-part="results"><div class="shop-page__toolbar"><form class="shop-page__sort" action="{{ route('marketplace') }}" method="get" data-shop-sort>
        @foreach(request()->except(['sort','page']) as $key=>$value)@if(is_scalar($value))<input type="hidden" name="{{ $key }}" value="{{ $value }}">@elseif(is_array($value))@foreach($value as $item)<input type="hidden" name="{{ $key }}[]" value="{{ $item }}">@endforeach @endif @endforeach
        <span>{{ __('Sort by') }}</span><x-admin.dropdown-select id="shop-sort" name="sort" label="Sort products" :value="$filters['sort'] ?? 'newest'" :options="[['value' => 'newest', 'label' => 'Newest'], ['value' => 'price_asc', 'label' => 'Price: Low to High'], ['value' => 'price_desc', 'label' => 'Price: High to Low']]" />
    </form></div>
        @if(!$products || $products->isEmpty())<x-empty-state title="{{ __('No matching crops') }}" message="Try a different search or clear the filters." />@else<div class="market-product-grid">@foreach($products as $product)<x-products.card :product="$product" :cart-ready="$cartReady" />@endforeach</div>@endif
        @if($products)<div data-ajax-pagination><x-admin.pagination :paginator="$products" /></div>@endif
    </div></div>
</div>
@endsection
