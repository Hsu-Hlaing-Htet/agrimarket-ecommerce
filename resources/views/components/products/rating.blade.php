@props(['product'])
@php
    $count = (int) ($product->visible_reviews_count ?? 0);
    $average = $count ? number_format((float) $product->visible_reviews_avg_rating, 1) : null;
    $filledStars = $count ? round((float) $product->visible_reviews_avg_rating * 2) / 2 : 0;
@endphp
<p {{ $attributes->class(['product-rating']) }} aria-label="{{ $count ? $average.' out of 5 stars from '.$count.' '.($count === 1 ? 'review' : 'reviews') : 'No product reviews yet' }}">
    <span class="product-rating__stars" aria-hidden="true">
        @for($star = 1; $star <= 5; $star++)
            @php($state = $filledStars >= $star ? 'full' : ($filledStars >= $star - 0.5 ? 'half' : 'empty'))
            <span class="product-rating__star product-rating__star--{{ $state }}">
                <x-admin.icon name="star" size="16" />
                @unless($state === 'empty')<span class="product-rating__star-fill"><x-admin.icon name="star" size="16" /></span>@endunless
            </span>
        @endfor
    </span>
    @if($count)<strong>{{ $average }}</strong><span>({{ $count }})</span>@else<span>{{ __('No reviews yet') }}</span>@endif
</p>
