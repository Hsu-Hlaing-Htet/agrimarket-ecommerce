@props(['breadcrumbs' => []])

<header class="admin-header">
    <div class="admin-header__start">
        <button class="admin-icon-button admin-sidebar-toggle" type="button" aria-label="Toggle sidebar" aria-controls="admin-sidebar" aria-expanded="false" data-sidebar-toggle>
            <x-admin.icon name="menu" size="20" />
        </button>
        <x-admin.breadcrumb :items="$breadcrumbs" />
    </div>

    <div class="admin-header__actions">
        <button class="admin-icon-button admin-theme-toggle" type="button" data-theme-toggle aria-label="Switch to dark mode" title="Switch to dark mode">
            <span class="admin-theme-toggle__moon"><x-admin.icon name="moon" size="19" /></span>
            <span class="admin-theme-toggle__sun"><x-admin.icon name="sun" size="19" /></span>
            <span class="sr-only" data-theme-toggle-label>Dark mode</span>
        </button>

        <details class="admin-profile-menu">
            <summary aria-label="Open admin profile menu">
                <span class="admin-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->first_name, 0, 1)) }}</span>
                <span class="admin-profile-menu__identity">
                    <strong>{{ trim(auth()->user()->first_name.' '.auth()->user()->last_name) }}</strong>
                    <small>Administrator</small>
                </span>
                <x-admin.icon name="chevron-down" size="16" />
            </summary>
            <div class="admin-profile-menu__panel">
                <div class="admin-profile-menu__details">
                    <strong>{{ trim(auth()->user()->first_name.' '.auth()->user()->last_name) }}</strong>
                    <span>{{ auth()->user()->email }}</span>
                </div>
                <a href="{{ route('account.edit') }}">Account profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Sign out</button>
                </form>
            </div>
        </details>
    </div>
</header>
