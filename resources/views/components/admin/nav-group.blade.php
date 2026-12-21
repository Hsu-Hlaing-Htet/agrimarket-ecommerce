@props(['id', 'label', 'active' => false])

<div
    class="admin-nav-group"
    data-admin-nav-group
    data-admin-nav-group-key="{{ $id }}"
    data-active="{{ $active ? 'true' : 'false' }}"
    data-expanded="{{ $active ? 'true' : 'false' }}"
>
    <button
        class="admin-nav-group__toggle"
        type="button"
        aria-expanded="{{ $active ? 'true' : 'false' }}"
        aria-controls="admin-nav-group-{{ $id }}"
        data-admin-nav-group-toggle
        data-sidebar-tooltip="{{ __($label) }}"
    >
        <span class="admin-nav-group__label">{{ __($label) }}</span>
        <span class="admin-nav-group__chevron" aria-hidden="true"><x-admin.icon name="chevron-right" size="15" /></span>
    </button>

    <div
        class="admin-nav-group__panel"
        id="admin-nav-group-{{ $id }}"
        data-admin-nav-group-panel
        aria-hidden="{{ $active ? 'false' : 'true' }}"
        @if (! $active) inert @endif
    >
        <div class="admin-nav-group__items">
            {{ $slot }}
        </div>
    </div>
</div>
