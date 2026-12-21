@props(['categories'])

<section class="harvest-categories" aria-labelledby="categories-title" data-harvest-categories>
    <div class="harvest-categories__heading">
        <div><h2 id="categories-title">{{ __('Shop by Category') }}</h2><p>{{ __('Explore Myanmar\'s local harvests.') }}</p></div>
        <a class="harvest-categories__view-all" href="{{ route('marketplace') }}">{{ __('View All') }}<x-admin.icon name="arrow-right" size="17" /></a>
    </div>
    @if($categories->isNotEmpty())
        <div class="harvest-categories__grid">
            @foreach($categories as $category)
                @php
                    // Presentation only; category names and visibility come from the database.
                    $name = mb_strtolower($category->name);
                    $image = match (true) {
                        str_contains($name, 'vegetable') => 'images/hero/cabbage.webp',
                        str_contains($name, 'fruit') => 'images/hero/mango.webp',
                        str_contains($name, 'oilseed') => 'images/categories/oilseeds.webp',
                        str_contains($name, 'pulse') => 'images/categories/pulses.webp',
                        str_contains($name, 'bean') => 'images/categories/beans.webp',
                        str_contains($name, 'grain'), str_contains($name, 'cereal') => 'images/categories/rice.webp',
                        str_contains($name, 'spice') => 'images/categories/spices.webp',
                        default => null,
                    };
                    if ($image && ! is_file(public_path($image))) $image = null;
                @endphp
                <a class="harvest-category" href="{{ route('marketplace', ['category' => $category->id]) }}" style="--category-delay: {{ min($loop->index, 6) * 70 }}ms">
                    <span class="harvest-category__image">@if($image)<img src="{{ asset($image) }}" data-category-image alt="" width="180" height="180" loading="lazy" decoding="async">@endif</span>
                    <span class="harvest-category__name">{{ $category->name }}</span>
                </a>
            @endforeach
        </div>
    @else
        <p class="harvest-categories__empty">{{ __('No categories are available right now.') }}</p>
    @endif
</section>
