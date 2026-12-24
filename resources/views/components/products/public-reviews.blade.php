@props(['product', 'reviews', 'distribution'])
@php
    $reviewCount = (int) ($product->visible_reviews_count ?? 0);
@endphp

<section class="public-product-reviews" id="customer-reviews" aria-labelledby="customer-reviews-heading">
    <div class="public-product-reviews__heading">
        <h2 id="customer-reviews-heading">{{ __('Customer Reviews') }}</h2>
        <span>{{ __('Reviews: :count', ['count' => number_format($reviewCount)]) }}</span>
    </div>

    @if ($reviewCount > 0)
        <div class="public-product-reviews__overview">
            <div class="public-product-reviews__average">
                <strong>{{ number_format((float) $product->visible_reviews_avg_rating, 1) }}</strong>
                <x-products.rating :product="$product" />
            </div>
            <div class="public-product-reviews__distribution" aria-label="{{ __('Rating distribution') }}">
                @for ($star = 5; $star >= 1; $star--)
                    @php
                        $ratingCount = $distribution[$star] ?? 0;
                    @endphp
                    <div class="public-product-reviews__distribution-row">
                        <span>{{ $star }} <span aria-hidden="true">★</span></span>
                        <div class="public-product-reviews__bar" role="meter" aria-label="{{ __('Stars: :count', ['count' => $star]) }}" aria-valuemin="0" aria-valuemax="{{ $reviewCount }}" aria-valuenow="{{ $ratingCount }}">
                            <span style="width: {{ round(($ratingCount / $reviewCount) * 100, 2) }}%"></span>
                        </div>
                        <span>{{ $ratingCount }}</span>
                    </div>
                @endfor
            </div>
        </div>
    @endif

    <div class="public-product-reviews__list">
        @forelse ($reviews ?? [] as $review)
            @php
                $firstName = $review->customer?->first_name;
                $lastInitial = $review->customer?->last_name ? mb_substr($review->customer->last_name, 0, 1).'.' : '';
                $displayName = trim(($firstName ?: __('Customer')).' '.$lastInitial);
            @endphp
            <article class="public-product-reviews__item">
                <div class="public-product-reviews__item-header">
                    <div>
                        <strong>{{ $displayName }}</strong>
                        <span class="public-product-reviews__verified">{{ __('Verified Purchase') }}</span>
                    </div>
                    <time datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->translatedFormat('d M Y') }}</time>
                </div>
                <x-feedback.rating :value="$review->rating" />
                <p>{{ $review->comment }}</p>
            </article>
        @empty
            <x-empty-state title="No reviews yet" message="Customer reviews will appear here after completed purchases." />
        @endforelse
    </div>

    @if ($reviews?->hasPages())
        <x-admin.pagination :paginator="$reviews" />
    @endif
</section>
