@props(['title', 'subtitle' => null])
<section class="admin-card admin-dashboard-panel">
    <div class="admin-card__header"><div><h2>{{ __($title) }}</h2>@if($subtitle)<p>{{ __($subtitle) }}</p>@endif</div></div>
    <div class="admin-dashboard-panel__body">{{ $slot }}</div>
</section>
