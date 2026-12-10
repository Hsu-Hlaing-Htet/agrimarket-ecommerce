@props(['title', 'eyebrow' => 'AgriMarket', 'intro' => null, 'status' => null])

<div class="page-shell public-page-shell">
    <header class="public-page-heading">
        <p class="brand-hero__eyebrow">{{ $eyebrow }}</p>
        <h1>{{ $title }}</h1>
        @if ($intro)<p>{{ $intro }}</p>@endif
    </header>
    @if ($status)
        <div class="rollout-banner" role="status"><span class="rollout-banner__dot"></span>{{ $status }}</div>
    @endif
    <section class="public-page-content">{{ $slot }}</section>
</div>
