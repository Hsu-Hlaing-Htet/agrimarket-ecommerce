@props(['context' => 'AgriMarket Portal', 'roleLabel' => null, 'hasSidebar' => false, 'admin' => false])

@php
    $portalUser = auth()->user();
    $displayName = trim($portalUser->first_name.' '.($portalUser->last_name ?? ''));
    $displayRole = $roleLabel ?? str_replace('_', ' ', ucfirst(strtolower($portalUser->role)));
@endphp

<header class="portal-header {{ $admin ? 'portal-header--admin' : '' }}">
    <div class="portal-header__inner">
        <div class="portal-header__start">
            @if ($hasSidebar)
                <button
                    class="portal-icon-button portal-header__menu"
                    type="button"
                    aria-label="Open navigation"
                    aria-controls="{{ $admin ? 'admin-sidebar' : 'portal-sidebar' }}"
                    aria-expanded="false"
                    data-sidebar-toggle
                >
                    <x-admin.icon name="menu" size="20" />
                </button>
            @endif
            <span class="portal-header__context">{{ $context }}</span>
        </div>

        <div class="portal-header__actions">
            @if ($admin)
                <x-portal.yangon-clock />
                <span class="portal-header__separator" aria-hidden="true"></span>
            @endif

            <button class="portal-icon-button portal-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" title="Switch to dark mode">
                <span class="portal-theme-toggle__moon"><x-admin.icon name="moon" size="19" /></span>
                <span class="portal-theme-toggle__sun"><x-admin.icon name="sun" size="19" /></span>
                <span class="sr-only" data-theme-toggle-label>Dark mode</span>
            </button>

            @if ($admin)
                <x-portal.notification-menu />
                <span class="portal-header__separator" aria-hidden="true"></span>
            @endif

            <details class="portal-profile-menu">
                <summary aria-label="Open profile menu">
                    <span class="portal-profile-menu__avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($portalUser->first_name, 0, 1)) }}</span>
                    <span class="portal-profile-menu__identity">
                        <strong>{{ $displayName }}</strong>
                        <small>{{ $displayRole }}</small>
                    </span>
                    <x-admin.icon name="chevron-down" size="16" />
                </summary>
                <div class="portal-profile-menu__panel">
                    <div class="portal-profile-menu__details">
                        <strong>{{ $displayName }}</strong>
                        <span>{{ $portalUser->email }}</span>
                        <small>{{ $displayRole }}</small>
                    </div>
                    <a href="{{ route('account.show') }}">Manage account</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Sign out</button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>
