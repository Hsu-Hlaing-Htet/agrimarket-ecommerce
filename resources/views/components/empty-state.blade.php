@props(['title', 'message', 'icon' => null])

<div {{ $attributes->class(['empty-state']) }}>
    @if ($icon)<span class="empty-state__icon" aria-hidden="true">{{ $icon }}</span>@endif
    <h2>{{ __($title) }}</h2>
    <p>{{ __($message) }}</p>
    {{ $slot }}
</div>
