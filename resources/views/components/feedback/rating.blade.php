@props(['value'])
<span class="inline-flex items-center gap-1 text-[var(--brand-harvest-gold)]" role="img" aria-label="{{ $value }} out of 5 stars">
    @for($star = 1; $star <= 5; $star++)
        <span class="{{ $star <= $value ? '[&_svg]:fill-current' : 'text-[var(--border)]' }}"><x-admin.icon name="star" size="16" /></span>
    @endfor
</span>
