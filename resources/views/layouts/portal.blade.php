@extends('layouts.app', [
    'title' => $portal['title'].' · AgriMarket',
    'portalTheme' => true,
    'portalTitle' => $portal['title'],
    'portalHasSidebar' => true,
])

@section('content')
    <div class="portal-shell {{ $portal['mobile_first'] ? 'portal-shell--mobile-first' : '' }}" data-portal-shell>
        <aside class="portal-sidebar" aria-label="{{ $portal['title'] }} navigation">
            <div class="portal-brand-header">
                <a class="portal-brand" href="{{ route('portal.'.$portal['key']) }}" aria-label="AgriMarket {{ $portal['title'] }}">
                    <span class="portal-brand__logo"><img src="{{ asset('images/brand/logo.png') }}" alt="" width="40" height="40"></span>
                    <span class="portal-brand__text"><strong>AgriMarket</strong><small>{{ $portal['title'] }}</small></span>
                </a>
                <button class="portal-icon-button portal-sidebar-toggle portal-sidebar-toggle--desktop" type="button" aria-label="{{ __('Collapse sidebar') }}" title="{{ __('Collapse sidebar') }}" aria-controls="portal-sidebar" aria-expanded="true" data-sidebar-toggle data-sidebar-toggle-desktop>
                    <span class="sidebar-toggle__icon sidebar-toggle__icon--expanded"><x-admin.icon name="chevron-left" size="18" /></span>
                    <span class="sidebar-toggle__icon sidebar-toggle__icon--collapsed"><x-admin.icon name="chevron-right" size="18" /></span>
                </button>
            </div>
            <p class="portal-sidebar__eyebrow">{{ $portal['title'] }}</p>
            <nav class="portal-navigation" aria-label="{{ $portal['title'] }} sections">
                <a class="portal-nav__item {{ request()->routeIs('admin.categories.*') ? '' : 'portal-nav__item--active' }}" href="{{ route('portal.'.$portal['key']) }}" aria-label="{{ __('Overview') }}" data-sidebar-tooltip="Overview">
                    <x-admin.icon name="dashboard" size="19" />
                    <span class="portal-nav__label">{{ __('Overview') }}</span>
                </a>
            @foreach ($portal['items'] as $item)
                @php
                    $itemLabel = strtolower($item);
                    $itemIcon = match (true) {
                        str_contains($itemLabel, 'kyc') => 'kyc',
                        str_contains($itemLabel, 'product') || str_contains($itemLabel, 'inventory') => 'product',
                        str_contains($itemLabel, 'order') || str_contains($itemLabel, 'history') => 'order',
                        str_contains($itemLabel, 'payment') || str_contains($itemLabel, 'cart') || str_contains($itemLabel, 'favourite') => 'payment',
                        str_contains($itemLabel, 'delivery') || str_contains($itemLabel, 'pickup') || str_contains($itemLabel, 'tracking') || str_contains($itemLabel, 'availability') => 'delivery',
                        str_contains($itemLabel, 'assignment') => 'assignment',
                        str_contains($itemLabel, 'marketplace') => 'category',
                        default => 'users',
                    };
                @endphp
                @if ($item === 'Marketplace' && $portal['key'] === 'customer')
                    <a class="portal-nav__item" href="{{ route('marketplace') }}" aria-label="{{ $item }}" data-sidebar-tooltip="{{ $item }}">
                        <x-admin.icon :name="$itemIcon" size="19" />
                        <span class="portal-nav__label">{{ $item }}</span>
                    </a>
                @elseif ($item === 'Category Management' && $portal['key'] === 'admin')
                    <a class="portal-nav__item {{ request()->routeIs('admin.categories.*') ? 'portal-nav__item--active' : '' }}" href="{{ route('admin.categories.index') }}" aria-label="{{ $item }}" data-sidebar-tooltip="{{ $item }}">
                        <x-admin.icon :name="$itemIcon" size="19" />
                        <span class="portal-nav__label">{{ $item }}</span>
                    </a>
                @elseif ($item === 'Incoming Assignments' && $portal['key'] === 'delivery-agent')
                    <a class="portal-nav__item {{ request()->routeIs('delivery-agent.assignments.*') ? 'portal-nav__item--active' : '' }}" href="{{ route('delivery-agent.assignments.index') }}" aria-label="{{ $item }}" data-sidebar-tooltip="{{ $item }}">
                        <x-admin.icon :name="$itemIcon" size="19" /><span class="portal-nav__label">{{ $item }}</span>
                    </a>
                @elseif ($item === 'My Profile')
                    <a class="portal-nav__item portal-nav__item--profile" href="{{ route('account.edit') }}" aria-label="{{ $item }}" data-sidebar-tooltip="{{ $item }}">
                        <x-admin.icon name="users" size="19" />
                        <span class="portal-nav__label">{{ $item }}</span>
                    </a>
                @else
                    <span class="portal-nav__item portal-nav__item--disabled" aria-disabled="true" aria-label="{{ $item }} — unavailable" data-sidebar-tooltip="{{ $item }} — Not available yet">
                        <x-admin.icon :name="$itemIcon" size="19" />
                        <span class="portal-nav__copy"><span class="portal-nav__label">{{ $item }}</span><small>{{ __('Not available yet') }}</small></span>
                    </span>
                @endif
            @endforeach
            </nav>
        </aside>
        <button class="portal-sidebar-overlay" type="button" aria-label="{{ __('Close navigation') }}" data-sidebar-overlay tabindex="-1"></button>

        <section class="portal-main" id="portal-main" aria-label="{{ $portal['title'] }} content">
            @yield('portal-content')
        </section>
    </div>
@endsection
