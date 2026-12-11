@php
    $errorCode = (int) $error['code'];
    $portalError = request()->is(
        'customer', 'customer/*',
        'farmer', 'farmer/*',
        'admin', 'admin/*',
        'delivery-agent', 'delivery-agent/*',
    );
    $dashboardRoute = null;

    if (! in_array($errorCode, [500, 503], true) && auth()->check()) {
        $dashboardRoute = match (auth()->user()->role) {
            \App\Models\User::ROLE_CUSTOMER => 'portal.customer',
            \App\Models\User::ROLE_FARMER => 'portal.farmer',
            \App\Models\User::ROLE_ADMIN => 'portal.admin',
            \App\Models\User::ROLE_DELIVERY_AGENT => 'portal.delivery-agent',
            default => null,
        };
    }

    $canRetry = in_array($errorCode, [500, 503], true) && request()->isMethod('GET');
    $retryUrl = $canRetry ? url()->current() : route('home');
@endphp
<!doctype html>
<html lang="en" data-app-shell="admin" data-theme="light" data-theme-scope="{{ $portalError ? 'portal' : 'public' }}" data-theme-storage-key="agrimarket-theme" data-theme-light-color="#FFFFFF" data-theme-dark-color="#FFFFFF">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F7F6EF">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16.png') }}">
    <title>{{ $error['title'] }} · AgriMarket</title>
    <x-theme-initializer />
    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/css/error.css', 'resources/js/app.js'])
</head>
<body class="admin-body">
    <main class="error-page" data-error-page>
        <div class="error-page__spotlight" aria-hidden="true">
            <span class="error-page__glow"></span>
        </div>

        <div class="error-page__shell">

            <section class="error-page__content" aria-labelledby="error-title">
                <div class="error-page__art" aria-hidden="true">
                    <span class="error-page__code">{{ $errorCode }}</span>
                    <span class="error-page__spark"></span>
                </div>

                <div class="error-page__copy">
                    <p class="error-page__eyebrow">AgriMarket · {{ $portalError ? 'Portal support' : 'Page support' }}</p>
                    <h1 id="error-title">{{ $error['title'] }}</h1>
                    <p class="error-page__description">{{ $error['description'] }}</p>

                    <nav class="error-page__actions" aria-label="Error page actions">
                        <div class="admin-page-heading__actions">
                            @if ($canRetry)
                                <x-button href="{{ $retryUrl }}">
                                    <x-admin.icon name="refresh" size="19" /> Try Again
                                </x-button>
                            @elseif ($errorCode === 419)
                                <x-button href="{{ route('login') }}">
                                    <x-admin.icon name="login" size="19" /> Sign in Again
                                </x-button>
                            @else
                                <x-button href="{{ route('home') }}">
                                    <x-admin.icon name="home" size="19" /> Return Home
                                </x-button>
                            @endif
                        </div>

                        <div class="admin-category-toolbar-form__actions">
                            <x-button href="{{ route('home') }}" variant="quiet" data-error-back>
                                <x-admin.icon name="chevron-left" size="16" /> Go Back
                            </x-button>

                            @if ($dashboardRoute)
                                <x-button href="{{ route($dashboardRoute) }}" variant="quiet">
                                    <x-admin.icon name="dashboard" size="16" /> Return to Dashboard
                                </x-button>
                            @endif
                        </div>
                    </nav>
                </div>
            </section>

        </div>
    </main>
</body>
</html>
