@props(['label', 'value', 'icon', 'tone' => 'neutral'])

<article class="admin-summary-card admin-summary-card--{{ $tone }}">
    <span class="admin-summary-card__icon"><x-admin.icon :name="$icon" size="18" /></span>
    <div class="admin-summary-card__content">
        <p>{{ $label }}</p>
        <strong>{{ $value }}</strong>
    </div>
</article>
