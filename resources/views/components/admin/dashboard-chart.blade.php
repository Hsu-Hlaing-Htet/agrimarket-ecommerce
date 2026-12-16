@props(['title', 'subtitle' => null])
<section class="admin-card admin-dashboard-panel">
    <div class="admin-card__header"><div><h2>{{ $title }}</h2>@if($subtitle)<p>{{ $subtitle }}</p>@endif</div></div>
    <div class="admin-dashboard-panel__body">{{ $slot }}</div>
</section>
