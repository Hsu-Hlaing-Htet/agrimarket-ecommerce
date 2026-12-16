@php
    $deliveryAgentShell = ($portalTheme ?? false)
        && auth()->check()
        && auth()->user()->hasRole(\App\Models\User::ROLE_DELIVERY_AGENT);
@endphp
<!doctype html>
<html lang="en" data-app-shell="{{ $deliveryAgentShell ? 'admin' : ((($portalTheme ?? false) && ! ($profileDesign ?? false)) ? 'portal' : 'customer') }}" data-theme="light" data-theme-scope="{{ ($portalTheme ?? false) ? 'portal' : 'public' }}" data-theme-storage-key="agrimarket-theme" data-theme-light-color="{{ $deliveryAgentShell ? '#F5F6F2' : '#F7F6EF' }}" data-theme-dark-color="{{ $deliveryAgentShell ? '#0D0F10' : '#122B1E' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $deliveryAgentShell ? '#F5F6F2' : '#F7F6EF' }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16.png') }}">
    <title>{{ $title ?? 'AgriMarket' }}</title>
    <x-theme-initializer />
    @vite($deliveryAgentShell
        ? ['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js']
        : ['resources/css/app.css', 'resources/js/app.js'])
</head>
<body @if($deliveryAgentShell) class="delivery-agent-shell admin-body" @elseif(! ($portalTheme ?? false) || ($profileDesign ?? false)) class="customer-storefront" @endif>
    <x-toast-container />
    @if (($portalTheme ?? false) && auth()->check())
        <x-portal.header
            :context="$portalTitle ?? 'AgriMarket Portal'"
            :has-sidebar="$portalHasSidebar ?? false"
        />
    @else
        <header class="site-header" data-public-navbar>
            <div class="site-header__inner">
                <div class="site-header__brand"><x-brand-logo /><span>AgriMarket</span></div>
                <nav class="site-nav" id="public-navigation" aria-label="Main navigation">
                    @foreach ([['home', 'Home', 'home'], ['marketplace', 'Shop', 'marketplace|products.*'], ['about', 'About', 'about'], ['how-it-works', 'How It Works', 'how-it-works'], ['contact', 'Contact', 'contact']] as [$destination, $label, $activeRoutes])
                        <a class="site-nav__link" data-letter-swap href="{{ route($destination) }}" @if(request()->routeIs(...explode('|', $activeRoutes))) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
                <div class="site-header__actions">
                    @auth
                        @if (auth()->user()->hasRole(\App\Models\User::ROLE_CUSTOMER))
                            @php
                                $cartCount = \Illuminate\Support\Facades\Schema::hasTable('cart_items')
                                    ? auth()->user()->cartItems()->count()
                                    : 0;
                            @endphp
                            <a class="site-nav__cart" href="{{ route('customer.cart.index') }}" aria-label="Cart, {{ $cartCount }} items" title="Cart">
                                <x-admin.icon name="cart" size="20" />
                                @if($cartCount > 0)<span class="site-nav__cart-count">{{ $cartCount }}</span>@endif
                            </a>
                            <details class="site-profile-menu" data-site-profile-menu>
                                <summary class="site-nav__profile" aria-label="Open profile menu">
                                    <x-portal.avatar :user="auth()->user()" />
                                    <x-admin.icon name="chevron-down" size="16" />
                                </summary>
                                <div class="site-profile-menu__panel">
                                    <div class="site-profile-menu__identity">
                                        <x-portal.avatar :user="auth()->user()" />
                                        <div><strong>{{ auth()->user()->full_name }}</strong><span>{{ auth()->user()->email }}</span></div>
                                    </div>
                                    <nav aria-label="Customer account">
                                        <a href="{{ route('account.edit') }}"><x-admin.icon name="users" size="18" />Profile</a>
                                        <a href="{{ route('customer.orders.index') }}"><x-admin.icon name="order" size="18" />Orders</a>
                                        <a href="{{ route('customer.feedback.index') }}"><x-admin.icon name="star" size="18" />Customer Feedback</a>
                                        <span aria-disabled="true" title="Favorites are not available yet"><x-admin.icon name="heart" size="18" />Favorites</span>
                                        <a href="{{ route('customer.cart.index') }}"><x-admin.icon name="cart" size="18" />Cart</a>
                                        <span class="site-profile-menu__divider" role="separator"></span>
                                        <a href="{{ route('faq') }}"><x-admin.icon name="help" size="18" />Help &amp; FAQ</a>
                                        <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="site-profile-menu__logout"><x-admin.icon name="logout" size="18" />Logout</button></form>
                                    </nav>
                                </div>
                            </details>
                        @else
                            @php
                            $portalRouteName = match (auth()->user()->role) {
                                'FARMER' => 'portal.farmer',
                                'ADMIN' => 'portal.admin',
                                'DELIVERY_AGENT' => 'portal.delivery-agent',
                            };
                            @endphp
                            <a class="site-nav__link" href="{{ route($portalRouteName) }}">My Portal</a>
                        @endif
                        @unless (auth()->user()->hasRole(\App\Models\User::ROLE_CUSTOMER))
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="site-nav__link site-nav__button site-nav__optional" type="submit">Sign out</button>
                            </form>
                        @endunless
                    @else
                        <a class="site-nav__link" href="{{ route('login') }}">Login</a>
                        <a class="site-nav__register" href="{{ route('register') }}">Register</a>
                    @endauth
                    <button class="site-header__menu-toggle" type="button" aria-label="Open navigation menu" aria-controls="public-navigation" aria-expanded="false" data-public-menu-toggle><x-admin.icon name="menu" size="22" /></button>
                </div>
            </div>
        </header>
    @endif

    <main>
        @yield('content')
    </main>

    @unless ($portalTheme ?? false)
        <x-public-footer />
    @else
    <footer class="site-footer">
        <div class="site-footer__inner">
            <div class="site-footer__brand"><x-brand-logo /><p>Connecting local crop farmers and customers.</p></div>
            <div><h2>Explore</h2><a href="{{ route('marketplace') }}">Shop</a><a href="{{ route('about') }}">About Us</a><a href="{{ route('how-it-works') }}">How It Works</a><a href="{{ route('faq') }}">FAQ</a></div>
            <div><h2>Support &amp; legal</h2><a href="{{ route('contact') }}">Contact Us</a><a href="{{ route('privacy') }}">Privacy Policy</a><a href="{{ route('terms') }}">Terms &amp; Conditions</a></div>
        </div>
        <p class="site-footer__copyright">AgriMarket</p>
    </footer>
    @endunless
</body>
</html>
