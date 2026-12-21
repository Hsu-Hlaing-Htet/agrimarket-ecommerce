@props(['reviews', 'showHidden' => false])

<section class="admin-card p-5 sm:p-6 mt-6" aria-labelledby="product-reviews-title">
    <h2 class="admin-section-heading" id="product-reviews-title">{{ __('Customer Reviews') }}</h2>
    @forelse ($reviews as $review)
        <article class="border-b border-[var(--border)] py-4 last:border-0">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <strong>{{ $review->customer?->full_name ?? 'Customer' }}</strong>
                    <x-feedback.rating :value="$review->rating" />
                    @if($showHidden && $review->is_hidden)<x-admin.status-badge status="HIDDEN" label="Hidden" />@endif
                </div>
                <time class="field-hint" datetime="{{ $review->created_at->toAtomString() }}">{{ $review->created_at->format('d M Y') }}</time>
            </div>
            <p class="mt-3 whitespace-pre-line break-words">{{ $review->comment }}</p>
        </article>
    @empty
        <x-empty-state title="{{ __('No reviews yet') }}" message="Customer reviews will appear here after completed purchases." />
    @endforelse
    <div class="mt-4"><x-admin.pagination :paginator="$reviews" /></div>
</section>
