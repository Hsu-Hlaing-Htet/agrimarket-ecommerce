<!doctype html>
<html lang="en" data-theme="light" data-theme-scope="{{ ($portalTheme ?? false) ? 'portal' : 'public' }}" data-theme-storage-key="agrimarket-theme">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F7F6EF">
    <title>{{ $title ?? 'AgriMarket' }}</title>
    <script>
        const root = document.documentElement;
        const themeColor = document.querySelector('meta[name="theme-color"]');

        if (root.dataset.themeScope === 'portal') {
            try {
                const savedTheme = localStorage.getItem(root.dataset.themeStorageKey);
                if (savedTheme === 'light' || savedTheme === 'dark') root.dataset.theme = savedTheme;
            } catch {}
        } else {
            root.dataset.theme = 'light';
        }

        themeColor?.setAttribute('content', root.dataset.theme === 'dark' ? '#122B1E' : '#F7F6EF');
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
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
                @if (($portalTheme ?? false) && auth()->check())
                    <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode">Dark mode</button>
                @endif
            </nav>
        </div>
    </header>

    <main>
        @if (session('status'))
            <div class="site-notice" role="status">
                @switch(session('status'))
                    @case('signed-out') You have signed out. @break
                    @case('account-created') Your account was created. Verify your email to use checkout later. @break
                    @case('email-verified') Your email is verified. @break
                    @case('email-changed') Verify your new email address to continue. @break
                    @case('profile-updated') Your profile was updated. @break
                    @case('verification-link-sent') A new verification link was sent. @break
                    @default {{ session('status') }}
                @endswitch
            </div>
        @endif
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
