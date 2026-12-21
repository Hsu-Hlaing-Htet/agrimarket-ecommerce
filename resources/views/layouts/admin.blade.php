<!doctype html>
<html lang="{{ app()->getLocale() }}" data-app-shell="admin" data-theme="light" data-theme-scope="portal" data-theme-storage-key="agrimarket-theme" data-theme-light-color="#F5F6F2" data-theme-dark-color="#0D0F10">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <x-js-translations />
    <meta name="theme-color" content="#F5F6F2">
    <x-site-favicon />
    <title>{{ __($pageTitle ?? 'Admin Panel') }} · AgriMarket</title>
    <x-theme-initializer />
    @vite(['resources/css/app.css', 'resources/css/admin.css', 'resources/js/app.js', 'resources/js/admin.js'])
</head>
<body class="admin-body">
    <x-toast-container />
    <div class="admin-shell" data-admin-shell>
        <x-admin.sidebar :portal="$sidebarPortal ?? null" />
        <button class="admin-sidebar-overlay" type="button" aria-label="{{ __('Close navigation') }}" data-sidebar-overlay tabindex="-1"></button>

        <div class="admin-workspace">
            <x-admin.header :context="$portalContext ?? 'Admin Panel'" :admin="$portalIsAdmin ?? true" />

            <main class="admin-content" id="admin-content" tabindex="-1">
                <x-admin.breadcrumb :items="$breadcrumbs ?? ['Admin', $pageTitle ?? 'Dashboard']" />
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
