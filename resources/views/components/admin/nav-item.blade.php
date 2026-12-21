@props([
    'label',
    'icon',
    'href' => null,
    'active' => false,
    'disabled' => false,
    'accessibleLabel' => null,
    'badge' => null,
])

@php
    $isDisabled = $disabled || ! $href;
    $accessibleLabel ??= $isDisabled ? __($label).' — '.__('Unavailable') : __($label).($badge > 0 ? ', '.$badge.' '.__('unread') : '');
    $classes = ['admin-nav-item'];

    if ($active) {
        $classes[] = 'admin-nav-item--active';
    }

    if ($isDisabled) {
        $classes[] = 'admin-nav-item--disabled';
    }
@endphp

@if ($isDisabled)
    <span class="{{ implode(' ', $classes) }}" aria-disabled="true" aria-label="{{ $accessibleLabel }}" data-sidebar-tooltip="{{ $accessibleLabel }}">
        <x-admin.icon :name="$icon" /><span class="admin-nav-item__label">{{ __($label) }}</span>
    </span>
@else
    <a class="{{ implode(' ', $classes) }}" href="{{ $href }}" aria-label="{{ $accessibleLabel }}" @if ($active) aria-current="page" @endif data-sidebar-tooltip="{{ __($label) }}">
        <x-admin.icon :name="$icon" /><span class="admin-nav-item__label">{{ __($label) }}</span>
        @if ($badge !== null && $badge > 0)<span class="admin-nav-item__badge" aria-label="{{ $badge }} {{ __('unread') }}">{{ $badge > 99 ? '99+' : $badge }}</span>@endif
    </a>
@endif
