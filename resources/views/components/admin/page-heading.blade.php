@props(['title', 'description' => null])

<header class="admin-page-heading">
    <div class="admin-page-heading__copy">
        <h1>{{ __($title) }}</h1>
        @if ($description)<p>{{ __($description) }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="admin-page-heading__actions">{{ $slot }}</div>
    @endif
</header>
