@props(['variant' => 'info', 'title' => null, 'message' => '', 'duration' => null, 'persistent' => false])

@php
    $titles = [
        'success' => 'Success',
        'error' => 'Something went wrong',
        'warning' => 'Please note',
        'info' => 'Information',
    ];
    $durations = ['success' => 4000, 'error' => 6000, 'warning' => 5000, 'info' => 5000];
    $variant = array_key_exists($variant, $titles) ? $variant : 'info';
    $title = is_string($title) && trim($title) !== '' ? $title : $titles[$variant];
    $message = is_string($message) ? $message : '';
    $duration = $duration === null ? $durations[$variant] : max(0, (int) $duration);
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
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" focusable="false">
            @switch($variant)
                @case('success')
                    <circle cx="12" cy="12" r="9"/><path d="m8 12 2.5 2.5L16 9"/>
                    @break
                @case('error')
                    <circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>
                    @break
                @case('warning')
                    <path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/>
                    @break
                @default
                    <circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>
            @endswitch
        </svg>
    </span>

    <div class="toast__content">
        <p class="toast__title">{{ $title }}</p>
        @if ($message !== '')
            <p class="toast__message">{{ $message }}</p>
        @endif
    </div>

    <button class="toast__dismiss" type="button" data-toast-dismiss aria-label="Dismiss notification: {{ $title }}">
        <span class="toast__dismiss-fill" aria-hidden="true"></span>
        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true" focusable="false">
            <path d="m18 6-12 12M6 6l12 12"/>
        </svg>
    </button>
</article>
