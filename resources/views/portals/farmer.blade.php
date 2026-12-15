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
                <div><h2>Selling is not enabled</h2><p>Farmer selling access requires KYC approval and Admin permission. Submit your application for Admin review.</p></div>
            </div>
        </section>
    @endunless

    <div class="admin-summary-grid" aria-label="Farm workspace overview">
        <a class="admin-summary-card farmer-dashboard-link" href="{{ route('farmer.products.index') }}">
            <span class="admin-summary-card__icon"><x-admin.icon name="product" size="21" /></span>
            <span class="admin-summary-card__content"><p>Products</p><strong>{{ number_format($farmerDashboard['products']) }}</strong></span>
        </a>
        <a class="admin-summary-card farmer-dashboard-link" href="{{ route('farmer.orders.index') }}">
            <span class="admin-summary-card__icon"><x-admin.icon name="order" size="21" /></span>
            <span class="admin-summary-card__content"><p>Orders</p><strong>{{ number_format($farmerDashboard['orders']) }}</strong></span>
        </a>
        <a class="admin-summary-card farmer-dashboard-link" href="{{ route('farmer.application.edit') }}">
            <span class="admin-summary-card__icon"><x-admin.icon name="kyc" size="21" /></span>
            <span class="admin-summary-card__content"><p>KYC Verification</p><x-admin.status-badge :status="$farmerDashboard['kyc']" /></span>
        </a>
    </div>

@endsection
