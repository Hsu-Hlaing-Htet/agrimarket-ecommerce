@extends('layouts.app', ['title' => $portal['title'].' · AgriMarket', 'portalTheme' => true])

@section('content')
    <div class="portal-shell {{ $portal['mobile_first'] ? 'portal-shell--mobile-first' : '' }}">
        <aside class="portal-sidebar" aria-label="{{ $portal['title'] }} navigation">
            <p class="portal-sidebar__eyebrow">{{ $portal['title'] }}</p>
            <a class="portal-nav__item {{ request()->routeIs('admin.categories.*') ? '' : 'portal-nav__item--active' }}" href="{{ route('portal.'.$portal['key']) }}">Overview</a>
            @foreach ($portal['items'] as $item)
                @if ($item === 'Marketplace' && $portal['key'] === 'customer')
                    <a class="portal-nav__item" href="{{ route('marketplace') }}">{{ $item }}</a>
                @elseif ($item === 'Category Management' && $portal['key'] === 'admin')
                    <a class="portal-nav__item {{ request()->routeIs('admin.categories.*') ? 'portal-nav__item--active' : '' }}" href="{{ route('admin.categories.index') }}">{{ $item }}</a>
                @elseif ($item === 'My Profile')
                    <a class="portal-nav__item portal-nav__item--profile" href="{{ route('account.edit') }}">{{ $item }}</a>
                @else
                    <span class="portal-nav__item portal-nav__item--disabled" aria-disabled="true"><span>{{ $item }}</span><small>Not available yet</small></span>
                @endif
            @endforeach
        </aside>

        <section class="portal-main" id="portal-main" aria-label="{{ $portal['title'] }} content">
            @yield('portal-content')
        </section>
    </div>
@endsection
