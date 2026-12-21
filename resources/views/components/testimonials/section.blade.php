@props([
    'testimonials' => [],
    'id' => 'customer-testimonials',
    'title' => 'What Our Customers Say',
    'description' => 'Customer perspectives on shopping for local crops with AgriMarket.',
])
@php
    // Callers supply only approved, consented platform-feedback display data.
    // Never pass user models, private fields, or product reviews to this component.
    $items = collect($testimonials)
        ->filter(fn ($item) => is_array($item) && is_string($item['name'] ?? null) && is_string($item['comment'] ?? null) && filled($item['name']) && filled($item['comment']) && (app()->environment('local') || !($item['sample'] ?? false)))
        ->take(18)->values();
    $rowCount = min(3, $items->count());
@endphp
@if($items->isNotEmpty())
    <section {{ $attributes->class(['landing-section', 'testimonials']) }} aria-labelledby="{{ $id }}-title" data-testimonials>
        <header class="testimonials__heading">
            <p class="eyebrow">{{ __('Community voices') }}</p>
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            <p>{{ $description }}</p>
            @if($items->contains(fn ($item) => $item['sample'] ?? false))<p class="testimonials__sample-note" role="note">{{ __('Local development includes clearly marked fictional demo feedback.') }}</p>@endif
        </header>
        <p class="sr-only" id="{{ $id }}-instructions">{{ __('Each row pauses on hover or keyboard focus and resumes when you leave it. With reduced motion, scroll each row manually.') }}</p>
        <div id="{{ $id }}-rows" class="testimonials__rows">
            @for($row = 0; $row < $rowCount; $row++)
                <div class="testimonials__viewport" tabindex="0" role="group" aria-label="{{ __('Customer feedback row :number', ['number' => $row + 1]) }}" aria-describedby="{{ $id }}-instructions" data-testimonial-row data-direction="{{ $row === 1 ? 'right' : 'left' }}" style="--testimonial-duration: {{ [50, 40, 60][$row] }}s">
                    <div class="testimonials__track" data-testimonial-track>
                        <div class="testimonials__group" data-testimonial-original>
                            @foreach($items->filter(fn ($item, $index) => $index % $rowCount === $row) as $item)
                                <x-testimonials.card :name="$item['name']" :comment="$item['comment']" :avatar-url="$item['avatar_url'] ?? null" :label="$item['label'] ?? 'Customer'" :rating="$item['rating'] ?? null" :sample="$item['sample'] ?? false" />
                            @endforeach
                        </div>
                    </div>
                </div>
            @endfor
        </div>
    </section>
@endif
