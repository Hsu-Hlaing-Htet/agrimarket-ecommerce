@props(['label', 'value', 'icon', 'comparison' => null, 'sparkline' => []])
<article {{ $attributes->class(['admin-summary-card', 'admin-dashboard-kpi']) }}>
    <div class="admin-dashboard-kpi__top"><span class="admin-summary-card__icon"><x-admin.icon :name="$icon" size="18" /></span><span class="admin-dashboard-kpi__label">{{ $label }}</span></div>
    <div class="admin-dashboard-kpi__bottom"><strong>{{ $value }}</strong><svg class="admin-dashboard-sparkline" viewBox="0 0 100 28" preserveAspectRatio="none" role="img" aria-label="{{ $sparkline ? 'Trend for '.$label : 'Historical trend unavailable for '.$label }}" @if($sparkline) data-sparkline='@json($sparkline)' @endif>@unless($sparkline)<text x="50" y="19" text-anchor="middle">—</text>@endunless</svg></div>
    <p class="admin-dashboard-kpi__comparison"><span class="{{ $comparison === 'New' || (is_numeric($comparison) && $comparison > 0) ? 'is-positive' : (is_numeric($comparison) && $comparison < 0 ? 'is-negative' : 'is-neutral') }}">{{ $comparison === null ? '—' : ($comparison === 'New' ? 'New' : (($comparison > 0 ? '+' : '').$comparison.'%')) }}</span> {{ __('vs previous period') }}</p>
</article>
