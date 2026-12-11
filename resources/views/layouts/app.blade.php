<!doctype html>
<html lang="en" data-theme="light" data-theme-scope="{{ ($portalTheme ?? false) ? 'portal' : 'public' }}" data-theme-storage-key="agrimarket-theme">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F7F6EF">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16.png') }}">
    <title>{{ $title ?? 'AgriMarket' }}</title>
    <x-theme-initializer />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <x-toast-container />
    @if (($portalTheme ?? false) && auth()->check())
        <x-portal.header
            :context="$portalTitle ?? 'AgriMarket Portal'"
            :has-sidebar="$portalHasSidebar ?? false"
        />
    @else
        <header class="site-header">
            <div class="site-header__inner">
                <x-brand-logo />
                <nav class="site-nav" aria-label="Main navigation">
                    <a class="site-nav__link" href="{{ route('home') }}">Home</a>
                    <a class="site-nav__link" href="{{ route('marketplace') }}">Shop</a>
                    <a class="site-nav__link site-nav__optional" href="{{ route('about') }}">About</a>
                    <a class="site-nav__link site-nav__optional" href="{{ route('how-it-works') }}">How it works</a>
                    <a class="site-nav__link site-nav__optional" href="{{ route('contact') }}">Contact</a>
                    @auth
                        @php
                            $portalRouteName = match (auth()->user()->role) {
                                'CUSTOMER' => 'portal.customer',
                                'FARMER' => 'portal.farmer',
                                'ADMIN' => 'portal.admin',
                                'DELIVERY_AGENT' => 'portal.delivery-agent',
                            };
                        @endphp
                        <a class="site-nav__link" href="{{ route($portalRouteName) }}">My Portal</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="site-nav__link site-nav__button site-nav__optional" type="submit">Sign out</button>
                        </form>
                    @else
                        <a class="site-nav__link" href="{{ route('login') }}">Login</a>
                        <a class="site-nav__register" href="{{ route('register') }}">Register</a>
                    @endauth
                </nav>
            </div>
        </header>
    @endif

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="site-footer__inner">
            <div class="site-footer__brand"><x-brand-logo /><p>Connecting local crop farmers and customers.</p></div>
            <div><h2>Explore</h2><a href="{{ route('marketplace') }}">Shop</a><a href="{{ route('about') }}">About Us</a><a href="{{ route('how-it-works') }}">How It Works</a><a href="{{ route('faq') }}">FAQ</a></div>
            <div><h2>Support &amp; legal</h2><a href="{{ route('contact') }}">Contact Us</a><a href="{{ route('privacy') }}">Privacy Policy</a><a href="{{ route('terms') }}">Terms &amp; Conditions</a></div>
        </div>
        <p class="site-footer__copyright">AgriMarket</p>
    </footer>
</body>
</html>
