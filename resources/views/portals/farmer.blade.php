@extends('layouts.admin', [
    'pageTitle' => 'Dashboard',
    'breadcrumbs' => ['Farmer', 'Dashboard'],
    'sidebarPortal' => $portal,
    'portalContext' => $portal['title'],
    'portalIsAdmin' => false,
])

@section('content')
    <x-admin.page-heading
        title="Dashboard"
        :description="$portal['greeting'].', '.$user->first_name.'. '.$portal['description']"
    />

    @unless ($user->selling_enabled)
        <section class="admin-card farmer-dashboard-note" aria-label="Farmer selling eligibility">
            <div class="admin-card__header">
                <div><h2>Selling is not enabled</h2><p>Farmer selling access requires KYC approval and Admin permission. Those workflows are not implemented yet.</p></div>
            </div>
        </section>
    @endunless

    <section class="admin-dashboard-card" aria-labelledby="farmer-dashboard-account-title">
        <div class="admin-dashboard-card__icon"><x-admin.icon name="farmer" size="22" /></div>
        <div class="admin-dashboard-card__content">
            <p class="admin-eyebrow">Account</p>
            <h2 id="farmer-dashboard-account-title">Your portal is ready to grow</h2>
            <p>No dashboard statistics or business actions are shown until the corresponding database and workflow features are implemented.</p>
        </div>
        <a class="admin-dashboard-card__link" href="{{ $portal['next_url'] }}">{{ $portal['next'] }} <span aria-hidden="true">→</span></a>
    </section>

    <section class="admin-card farmer-dashboard-note" aria-labelledby="farmer-notifications-title">
        <div class="admin-card__header">
            <div><p class="admin-eyebrow">Notifications</p><h2 id="farmer-notifications-title">Stay informed</h2><p>Your own notification history and read status will appear here after the notification workflow is implemented.</p></div>
        </div>
    </section>
@endsection
