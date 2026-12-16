@props([
    'name',
    'comment',
    'avatarUrl' => null,
    'label' => 'Customer',
    'rating' => null,
    'sample' => false,
])
@php
    $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $initials = mb_strtoupper(implode('', array_map(fn ($word) => mb_substr($word, 0, 1), array_slice($words, 0, 2))));
    $stars = filter_var($rating, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
    $image = is_string($avatarUrl) && (preg_match('~^https?://~i', $avatarUrl) || (str_starts_with($avatarUrl, '/') && !str_starts_with($avatarUrl, '//'))) ? $avatarUrl : null;
@endphp
<figure class="testimonial-card">
    <figcaption class="testimonial-card__identity">
        <span class="testimonial-card__avatar" aria-hidden="true">
            <span data-testimonial-initials>{{ $initials ?: 'C' }}</span>
            @if($image)<img src="{{ $image }}" alt="" width="42" height="42" loading="lazy" decoding="async" referrerpolicy="no-referrer" data-testimonial-image>@endif
        </span>
        <span class="testimonial-card__person"><strong>{{ $name }}</strong><span>{{ $sample ? 'Sample · ' : '' }}{{ $label }}</span></span>
    </figcaption>
    <blockquote><p>{{ $comment }}</p></blockquote>
    @if($stars !== false)
        <div class="testimonial-card__rating" role="img" aria-label="{{ $stars }} out of 5 stars">
            @for($star = 1; $star <= 5; $star++)<span class="{{ $star <= $stars ? 'is-filled' : '' }}"><x-admin.icon name="star" size="16" /></span>@endfor
        </div>
    @endif
</figure>
