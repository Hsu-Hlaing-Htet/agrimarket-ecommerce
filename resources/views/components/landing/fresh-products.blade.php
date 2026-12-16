@props(['products', 'cartReady' => false])
<section class="fresh-products" aria-labelledby="products-title" data-product-carousel>
    <div class="fresh-products__heading">
        <div><h2 id="products-title">Fresh Products</h2><p>Discover fresh harvests from our local farmers.</p></div>
        <x-button variant="quiet" :href="route('marketplace')">View All Products<x-admin.icon name="arrow-right" size="17" /></x-button>
    </div>
    @if($products->isNotEmpty())
        <div class="fresh-products__navigation" aria-label="Product carousel controls">
            <button type="button" class="fresh-products__arrow" data-carousel-previous aria-label="Previous products" aria-controls="fresh-product-track" disabled><x-admin.icon name="arrow-left" size="19" /></button>
            <button type="button" class="fresh-products__arrow" data-carousel-next aria-label="Next products" aria-controls="fresh-product-track" disabled><x-admin.icon name="arrow-right" size="19" /></button>
        </div>
        <div class="fresh-products__track" id="fresh-product-track" data-carousel-track tabindex="0" role="region" aria-label="Fresh products, scroll for more">
            @foreach($products as $product)<x-products.card :product="$product" :cart-ready="$cartReady" landing />@endforeach
        </div>
    @else
        <x-empty-state title="No products to show" message="Eligible crop listings will appear here when available." />
    @endif
</section>
