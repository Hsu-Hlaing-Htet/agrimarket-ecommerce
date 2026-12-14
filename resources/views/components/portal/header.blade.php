@props(['context' => 'AgriMarket Portal', 'roleLabel' => null, 'hasSidebar' => false, 'admin' => false, 'workspace' => false])

@php
    $portalUser = auth()->user();
    $displayName = $portalUser->full_name;
    $farmerProfileMenu = $portalUser->role === \App\Models\User::ROLE_FARMER;
    $approvedKyc = $farmerProfileMenu && $portalUser->latestKycSubmission?->status === 'APPROVED';
    $displayRole = $roleLabel ?? str_replace('_', ' ', ucfirst(strtolower($portalUser->role)));
@endphp

<header class="portal-header {{ $admin || $workspace ? 'portal-header--admin' : '' }}">
    <div class="portal-header__inner">
        <div class="portal-header__start">
            @if ($hasSidebar)
                <button
                    class="portal-icon-button portal-header__menu"
                    type="button"
                    aria-label="Open navigation"
                    aria-controls="{{ $admin || $workspace ? 'admin-sidebar' : 'portal-sidebar' }}"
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

            @if ($admin || $farmerProfileMenu)
                <x-portal.notification-menu />
                <span class="portal-header__separator" aria-hidden="true"></span>
            @endif

            <details class="portal-profile-menu">
                <summary aria-label="Open profile menu">
                    <x-portal.avatar :user="$portalUser" />
                    <span class="portal-profile-menu__identity">
                        <strong>{{ $displayName }}</strong>
                        <span class="portal-profile-menu__role"><small>{{ $displayRole }}</small>@if ($approvedKyc)<span class="portal-profile-menu__kyc-check" aria-label="KYC approved" title="KYC approved"><x-admin.icon name="check" size="11" /></span>@endif</span>
                    </span>
                    <x-admin.icon name="chevron-down" size="16" />
                </summary>
                <div class="portal-profile-menu__panel">
                    <div class="portal-profile-menu__details">
                        @if ($farmerProfileMenu)<x-portal.avatar :user="$portalUser" />@endif
                        <strong>{{ $displayName }}</strong>
                        @unless ($farmerProfileMenu)<span>{{ $portalUser->email }}</span>@endunless
                        <span class="portal-profile-menu__role"><small>{{ $displayRole }}</small>@if ($approvedKyc)<span class="portal-profile-menu__kyc-check" aria-label="KYC approved" title="KYC approved"><x-admin.icon name="check" size="11" /></span>@endif</span>
                    </div>
                    <a href="{{ $farmerProfileMenu ? route('account.edit') : route('account.show') }}">{{ $farmerProfileMenu ? 'My Profile' : 'Manage account' }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">{{ $farmerProfileMenu ? 'Logout' : 'Sign out' }}</button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>
