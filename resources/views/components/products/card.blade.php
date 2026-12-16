@props(['product', 'cartReady' => false, 'showActions' => true, 'landing' => false])
@php
    $image = $product->images->firstWhere('is_main', true) ?? $product->images->first();
    $detailsUrl = route('products.show', ['slug' => $product->slug]);
    $available = bcsub((string)$product->stock_kg, (string)($product->reserved_kg ?? '0'), 2);
    $outOfStock = bccomp($available, '0', 2) <= 0;
    $lowStock = !$outOfStock && bccomp($available, '10', 2) < 0;
    $stockLabel = $outOfStock ? 'Out of Stock' : ($lowStock ? 'Low Stock' : 'In Stock');
    $photo = $image ? \Illuminate\Support\Facades\Storage::url($image->path) : null;
    $secondPhoto = null;
    $demoPhoto = false;
    if ($landing) {
        $photos = \App\Support\LandingProductImages::resolve($product);
        $photo = $photos['main'];
        $secondPhoto = $photos['second'];
        $demoPhoto = $photos['cutout'];
    }
@endphp
<article {{ $attributes->class(['market-product-card']) }} data-product-card>
    <a class="market-product-card__media" href="{{ $detailsUrl }}" aria-label="View {{ $product->name }}" data-product-image-frame>
        <span class="market-product-card__placeholder" @if($photo) hidden @endif data-product-image-fallback><x-admin.icon name="product" size="32" /><span class="sr-only">Image unavailable</span></span>
        @if($photo)<img @class(['is-crop-cutout' => $demoPhoto]) src="{{ $photo }}" alt="{{ $product->name }}" width="640" height="480" loading="lazy" decoding="async" data-product-image>@endif
        @if($secondPhoto)<img class="fresh-products__second-image" src="{{ $secondPhoto }}" alt="" width="640" height="480" loading="lazy" decoding="async" data-carousel-second-image>@endif
        @if($landing)<span class="fresh-products__stock {{ $outOfStock ? 'is-out' : ($lowStock ? 'is-low' : 'is-in') }}">{{ $stockLabel }}</span>@endif
    </a>
    <div class="market-product-card__content">
        <span class="market-product-card__category">{{ $product->category->name }}</span>
        @unless($landing)<p class="market-product-card__farmer">{{ $product->farmer->farmerProfile?->farm_name ?: $product->farmer->full_name }}</p>@endunless
        <h2><a href="{{ $detailsUrl }}">{{ $product->name }}</a></h2>
        @if($landing)<p class="market-product-card__farmer"><x-portal.avatar :user="$product->farmer" /><span>{{ $product->farmer->full_name }}</span></p>@endif
        <strong class="market-product-card__price">{{ number_format((int)$product->price_mmk_per_kg) }} <span>MMK/kg</span></strong>
        @unless($landing)<p class="market-product-card__stock {{ $outOfStock ? 'is-out' : ($lowStock ? 'is-low' : 'is-in') }}"><span aria-hidden="true"></span>{{ $stockLabel }}</p>@endunless
        @if($showActions)<x-products.cart-action :product="$product" :cart-ready="$cartReady" :available="$available" />@endif
    </div>
</article>
