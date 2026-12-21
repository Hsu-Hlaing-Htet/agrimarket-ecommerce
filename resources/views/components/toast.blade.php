@props(['variant' => 'info', 'title' => null, 'message' => '', 'duration' => null, 'persistent' => false])

@php
    $variants = config('toasts.variants');
    $variant = array_key_exists($variant, $variants) ? $variant : 'info';
    $title = is_string($title) && trim($title) !== '' ? $title : $variants[$variant]['title'];
    $message = is_string($message) ? $message : '';
    $duration = $duration === null ? $variants[$variant]['duration'] : max(0, (int) $duration);
@endphp

<article
    class="toast toast--{{ $variant }}"
    data-toast
    data-toast-variant="{{ $variant }}"
    data-toast-duration="{{ $persistent ? 0 : $duration }}"
    data-toast-persistent="{{ $persistent ? 'true' : 'false' }}"
    role="{{ $variant === 'error' ? 'alert' : 'status' }}"
    aria-live="{{ $variant === 'error' ? 'assertive' : 'polite' }}"
    aria-atomic="true"
>
    <span class="toast__icon" aria-hidden="true">
        <x-toast-icon :variant="$variant" />
    </span>

    <div class="toast__content">
        <p class="toast__title">{{ __($title) }}</p>
        @if ($message !== '')
            <p class="toast__message">{{ __($message) }}</p>
        @endif
    </div>

    <button class="toast__dismiss" type="button" data-toast-dismiss aria-label="{{ __('Dismiss notification: :title', ['title' => __($title)]) }}">
        <span class="toast__dismiss-fill" aria-hidden="true"></span>
        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false">
            <path d="m18 6-12 12M6 6l12 12"/>
        </svg>
    </button>
</article>
