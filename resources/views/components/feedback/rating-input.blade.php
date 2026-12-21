@props(['name' => 'rating', 'value' => 0, 'legend' => 'Rating', 'ariaLabel' => 'Choose a rating', 'error' => null])
@php
    $selectedRating = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]) ?: 0;
    $ratingLabels = ['Very poor', 'Poor', 'Okay', 'Good', 'Excellent'];
@endphp

<fieldset class="feedback-rating" data-feedback-rating @if($error) aria-invalid="true" @endif>
    <legend>{{ __($legend) }}</legend>
    <div class="feedback-rating__control">
        <div class="feedback-rating__stars" role="radiogroup" aria-label="{{ __($ariaLabel) }}">
            @foreach ($ratingLabels as $index => $ratingLabel)
                @php($star = $index + 1)
                <label class="feedback-rating__star @if($star <= $selectedRating) is-selected @endif" data-rating-value="{{ $star }}" title="{{ __($ratingLabel) }}">
                    <input type="radio" name="{{ $name }}" value="{{ $star }}" @checked($selectedRating === $star) @if($star === 1) required @endif>
                    <x-admin.icon name="star" size="29" />
                    <span class="sr-only">{{ $star }} {{ __($star === 1 ? 'star' : 'stars') }} — {{ __($ratingLabel) }}</span>
                </label>
            @endforeach
        </div>
        <span class="feedback-rating__label" data-rating-label aria-live="polite">{{ __($selectedRating ? $ratingLabels[$selectedRating - 1] : 'Select a rating') }}</span>
    </div>
    @if($error)<p class="field-error">{{ $error }}</p>@endif
</fieldset>
