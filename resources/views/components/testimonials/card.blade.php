@props([
    'name',
    'comment',
    'rating' => null,
])
@php
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = mb_strtoupper(implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
    $stars = filter_var($rating, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
@endphp
<figure class="testimonial-card">
    <figcaption class="testimonial-card__identity">
        <span class="testimonial-card__avatar" aria-hidden="true">
            <span data-testimonial-initials>{{ $initials ?: 'C' }}</span>
        </span>
        <span class="testimonial-card__person"><strong>{{ $name }}</strong></span>
    </figcaption>
    <blockquote><p>{{ $comment }}</p></blockquote>
    @if($stars !== false)
        <div class="testimonial-card__rating" role="img" aria-label="{{ $stars }} out of 5 stars">
            @for($star = 1; $star <= 5; $star++)<span class="{{ $star <= $stars ? 'is-filled' : '' }}"><x-admin.icon name="star" size="16" /></span>@endfor
        </div>
    @endif
</figure>
