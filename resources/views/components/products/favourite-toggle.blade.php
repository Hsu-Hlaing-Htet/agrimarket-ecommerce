@props(['product'])
@php
    $customer = auth()->user()?->hasRole(\App\Models\User::ROLE_CUSTOMER) ?? false;
    $hasFavourites = false;
    if ($customer) {
        $hasFavourites = request()->attributes->get('favourites_table_exists');
        if ($hasFavourites === null) {
            $hasFavourites = \Illuminate\Support\Facades\Schema::hasTable('favourites');
            request()->attributes->set('favourites_table_exists', $hasFavourites);
        }
    }
@endphp
@if($customer && $hasFavourites)
    @php
        $savedIds = request()->attributes->get('customer_favourite_ids');
        if ($savedIds === null) {
            $savedIds = auth()->user()->favourites()->pluck('product_id')->flip();
            request()->attributes->set('customer_favourite_ids', $savedIds);
        }
        $saved = $savedIds->has($product->id);
    @endphp
    <form class="product-favourite" method="POST" action="{{ $saved ? route('customer.favourites.destroy', $product) : route('customer.favourites.store', $product) }}" data-favourite-toggle data-store-url="{{ route('customer.favourites.store', $product) }}" data-delete-url="{{ route('customer.favourites.destroy', $product) }}">
        @csrf
        @if($saved) @method('DELETE') @endif
        <button type="submit" aria-label="{{ $saved ? 'Remove from' : 'Add to' }} Favorites: {{ $product->name }}" aria-pressed="{{ $saved ? 'true' : 'false' }}" title="{{ $saved ? 'Remove from Favorites' : 'Add to Favorites' }}" data-product-name="{{ $product->name }}"><x-admin.icon name="heart" size="21" /></button>
        <span class="sr-only" role="status" aria-live="polite"></span>
        <span class="product-favourite__error" role="alert" hidden></span>
    </form>
@elseif(!auth()->check())
    <a class="product-favourite" href="{{ route('login') }}" aria-label="{{ __('Sign in to save :product', ['product' => $product->name]) }}" title="{{ __('Sign in to save') }}"><x-admin.icon name="heart" size="21" /></a>
@endif
