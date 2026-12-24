@props(['context' => 'AgriMarket Portal', 'roleLabel' => null, 'hasSidebar' => false, 'admin' => false, 'workspace' => false])

@php
    $portalUser = auth()->user();
    $displayName = $portalUser->full_name;
    $farmerProfileMenu = $portalUser->role === \App\Models\User::ROLE_FARMER;
    $approvedKyc = $farmerProfileMenu && $portalUser->latestKycSubmission?->status === 'APPROVED';
    $displayRole = __($roleLabel ?? str_replace('_', ' ', ucfirst(strtolower($portalUser->role))));
    $deliveryAgentPortal = $portalUser->role === \App\Models\User::ROLE_DELIVERY_AGENT;
    $agentBusy = $deliveryAgentPortal && \App\Models\DeliveryAssignment::query()->where('agent_id', $portalUser->id)->where('status', 'ACCEPTED')->exists();
@endphp

<header class="portal-header {{ $admin || $workspace || $deliveryAgentPortal ? 'portal-header--admin' : '' }}">
    <div class="portal-header__inner">
        <div class="portal-header__start">
            @if ($hasSidebar)
                <button
                    class="portal-icon-button portal-header__menu"
                    type="button"
                    aria-label="{{ __('Open navigation') }}"
                    aria-controls="{{ $admin || $workspace ? 'admin-sidebar' : 'portal-sidebar' }}"
                    aria-expanded="false"
                    data-sidebar-toggle
                >
                    <x-admin.icon name="menu" size="20" />
                </button>
            @endif
            @if ($deliveryAgentPortal)
                <a class="portal-brand portal-header__brand" href="{{ route('delivery-agent.assignments.index') }}" aria-label="{{ __('AgriMarket Delivery Agent Portal') }}">
                    <span class="portal-brand__logo"><img src="{{ asset('images/brand/logo.png') }}" alt="" width="40" height="40"></span>
                    <span class="portal-brand__text"><strong>AgriMarket</strong><small>{{ __('Delivery Agent') }}</small></span>
                </a>
            @else
                <span class="portal-header__context">{{ __($context) }}</span>
            @endif
        </div>

        <div class="portal-header__actions">
            <x-language-switcher />
            @if ($admin || ($workspace && $farmerProfileMenu))
                <x-portal.yangon-clock />
                <span class="portal-header__separator" aria-hidden="true"></span>
            @endif

            <button class="portal-icon-button portal-theme-toggle" type="button" data-theme-toggle aria-label="{{ __('Switch to dark mode') }}" title="{{ __('Switch to dark mode') }}">
                <span class="portal-theme-toggle__moon"><x-admin.icon name="moon" size="19" /></span>
                <span class="portal-theme-toggle__sun"><x-admin.icon name="sun" size="19" /></span>
                <span class="sr-only" data-theme-toggle-label>{{ __('Dark mode') }}</span>
            </button>

            @if ($admin || $farmerProfileMenu || $deliveryAgentPortal || $portalUser->role === \App\Models\User::ROLE_CUSTOMER)
                <x-portal.notification-menu />
                <span class="portal-header__separator" aria-hidden="true"></span>
            @endif

            @if ($deliveryAgentPortal)
                <details class="site-profile-menu" data-site-profile-menu>
                    <summary class="site-nav__profile" aria-label="{{ __('Open profile menu; availability: :status', ['status' => __($agentBusy ? 'Busy' : ($portalUser->is_online ? 'Online' : 'Offline'))]) }}" title="{{ __('Profile') }} · {{ __($agentBusy ? 'Busy' : ($portalUser->is_online ? 'Online' : 'Offline')) }}">
                        <span class="agent-presence-avatar">
                            <x-portal.avatar :user="$portalUser" />
                            <span class="agent-presence-avatar__dot {{ $agentBusy ? 'is-busy' : ($portalUser->is_online ? 'is-online' : 'is-offline') }}" aria-hidden="true"></span>
                        </span>
                        <x-admin.icon name="chevron-down" size="16" />
                    </summary>
                    <div class="site-profile-menu__panel">
                        <div class="site-profile-menu__identity">
                            <x-portal.avatar :user="$portalUser" />
                            <div><strong>{{ $displayName }}</strong><span>{{ $portalUser->email }}</span></div>
                        </div>
                        <div class="agent-availability-section">
                            <form method="POST" action="{{ route('delivery-agent.availability') }}" data-agent-availability-form>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_online" value="{{ $portalUser->is_online ? 0 : 1 }}">
                            <div class="agent-availability-section__row"><div><strong>{{ __('Availability') }}</strong><span class="agent-availability-section__status"><span class="agent-presence-avatar__dot {{ $agentBusy ? 'is-busy' : ($portalUser->is_online ? 'is-online' : 'is-offline') }}" aria-hidden="true"></span><span data-agent-availability-label>{{ __($agentBusy ? 'Busy' : ($portalUser->is_online ? 'Online' : 'Offline')) }}</span></span></div><button type="submit" class="product-status-toggle agent-availability-action" role="switch" aria-label="{{ __('Delivery availability') }}" aria-checked="{{ $portalUser->is_online ? 'true' : 'false' }}" data-agent-availability-toggle @disabled($agentBusy) title="{{ __($agentBusy ? 'Complete your active delivery before changing availability' : 'Change availability') }}"><span></span></button></div>
                                <span class="agent-availability-section__error" data-agent-availability-error role="alert" hidden></span>
                            </form>
                        </div>
                        <nav aria-label="{{ __('Delivery agent account') }}">
                            <a href="{{ route('delivery-agent.assignments.index') }}"><x-admin.icon name="order" size="18" />{{ __('Orders') }}</a>
                            <a href="{{ route('delivery-agent.history') }}"><x-admin.icon name="clock" size="18" />{{ __('History') }}</a>
                            <a href="{{ route('account.edit') }}"><x-admin.icon name="users" size="18" />{{ __('Profile') }}</a>
                            <a href="{{ route('account.security') }}"><x-admin.icon name="shield-check" size="18" />{{ __('Security') }}</a>
                            <span class="site-profile-menu__divider" role="separator"></span>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="site-profile-menu__logout"><x-admin.icon name="logout" size="18" />{{ __('Logout') }}</button></form>
                        </nav>
                    </div>
                </details>
            @else
                <details class="portal-profile-menu">
                    <summary aria-label="{{ __('Open profile menu') }}">
                        <x-portal.avatar :user="$portalUser" />
                        <span class="portal-profile-menu__identity">
                            <strong>{{ $displayName }}</strong>
                            <span class="portal-profile-menu__role"><small>{{ $displayRole }}</small>@if ($approvedKyc)<span class="portal-profile-menu__kyc-check" aria-label="{{ __('KYC approved') }}" title="{{ __('KYC approved') }}"><x-admin.icon name="check" size="11" /></span>@endif</span>
                        </span>
                        <x-admin.icon name="chevron-down" size="16" />
                    </summary>
                    <div class="portal-profile-menu__panel">
                        <div class="portal-profile-menu__details">
                            @if ($farmerProfileMenu)<x-portal.avatar :user="$portalUser" />@endif
                            <strong>{{ $displayName }}</strong>
                            @unless ($farmerProfileMenu)<span>{{ $portalUser->email }}</span>@endunless
                            <span class="portal-profile-menu__role"><small>{{ $displayRole }}</small>@if ($approvedKyc)<span class="portal-profile-menu__kyc-check" aria-label="{{ __('KYC approved') }}" title="{{ __('KYC approved') }}"><x-admin.icon name="check" size="11" /></span>@endif</span>
                        </div>
                        <nav aria-label="{{ __(':role account', ['role' => $displayRole]) }}">
                            <a href="{{ $farmerProfileMenu ? route('account.edit') : route('account.show') }}"><x-admin.icon name="users" size="18" />{{ __('Profile') }}</a>
                            <a href="{{ route('account.security') }}"><x-admin.icon name="shield-check" size="18" />{{ __('Security') }}</a>
                            <span class="site-profile-menu__divider" role="separator"></span>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="site-profile-menu__logout"><x-admin.icon name="logout" size="18" />{{ __('Logout') }}</button></form>
                        </nav>
                    </div>
                </details>
            @endif
        </div>
    </div>
</header>
