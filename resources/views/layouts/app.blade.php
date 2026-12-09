<!doctype html>
<html lang="en" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#fafbf9">
    <title>{{ $title ?? 'AgriMarket' }}</title>
    <script>
        try {
            const theme = localStorage.getItem('agrimarket-theme');
            if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
        } catch {}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <header class="site-header">
        <div class="site-header__inner">
            <x-brand-logo />
            <button class="theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode">Dark mode</button>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="site-footer">AgriMarket</footer>
</body>
</html>
