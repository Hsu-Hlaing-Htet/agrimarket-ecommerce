@props([
    'testimonials' => [],
    'preview' => false,
    'id' => 'customer-testimonials',
    'title' => 'What Our Customers Say',
    'description' => 'Customer perspectives on shopping for local crops with AgriMarket.',
])
@php
    // Future callers must supply only consented, moderated platform-feedback display data.
    // Never pass user models, private fields, or product reviews to this component.
    $isPreview = $preview && app()->environment('local');
    $source = $testimonials;
    if ($isPreview) {
        $source = require resource_path('data/testimonial-samples.php');
    }
    $items = collect($source)
        ->filter(fn ($item) => is_array($item) && is_string($item['name'] ?? null) && is_string($item['comment'] ?? null) && filled($item['name']) && filled($item['comment']) && ($isPreview || !($item['sample'] ?? false)))
        ->take(18)->values();
    $rowCount = min(3, $items->count());
@endphp
@if($items->isNotEmpty())
    <section {{ $attributes->class(['landing-section', 'testimonials']) }} aria-labelledby="{{ $id }}-title" data-testimonials data-paused="false">
        <header class="testimonials__heading">
            <p class="eyebrow">Community voices</p>
            <h2 id="{{ $id }}-title">{{ $title }}</h2>
            <p>{{ $description }}</p>
            @if($isPreview)<p class="testimonials__sample-note" role="note">Local UI preview — fictional sample content, not actual customer feedback.</p>@endif
        </header>
        <div class="testimonials__controls"><x-button variant="quiet" aria-pressed="false" :aria-controls="$id.'-rows'" data-testimonials-toggle hidden>Pause scrolling</x-button></div>
        <p class="sr-only" id="{{ $id }}-instructions">Scrolling pauses when you hover over or focus this section. Use Pause scrolling to stop movement. With reduced motion, scroll each row manually.</p>
        <div id="{{ $id }}-rows" class="testimonials__rows">
            @for($row = 0; $row < $rowCount; $row++)
                <div class="testimonials__viewport" tabindex="0" role="group" aria-label="Customer feedback row {{ $row + 1 }}" aria-describedby="{{ $id }}-instructions" data-testimonial-row data-direction="{{ $row === 1 ? 'right' : 'left' }}" data-duration="{{ [50, 40, 60][$row] }}">
                    <div class="testimonials__track" data-testimonial-track>
                        <div class="testimonials__group" data-testimonial-original>
                            @foreach($items->filter(fn ($item, $index) => $index % $rowCount === $row) as $item)
                                <x-testimonials.card :name="$item['name']" :comment="$item['comment']" :avatar-url="$item['avatar_url'] ?? null" :label="$item['label'] ?? 'Customer'" :rating="$item['rating'] ?? null" :sample="$isPreview" />
                            @endforeach
                        </div>
                    </div>
                </div>
            @endfor
        </div>
    </section>
@endif
