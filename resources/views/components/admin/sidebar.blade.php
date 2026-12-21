@props(['portal' => null])
@php
    $isFarmer = ($portal['key'] ?? null) === 'farmer';
    $portalTitle = $isFarmer ? $portal['title'] : 'Admin Panel';
    $dashboardUrl = route($isFarmer ? 'portal.farmer' : 'portal.admin');
@endphp

<aside class="admin-sidebar" id="admin-sidebar" aria-label="{{ __($isFarmer ? 'Farmer' : 'Admin') }} {{ __('navigation') }}" data-admin-sidebar>
    <div class="admin-brand-header">
        <a class="admin-brand" href="{{ $dashboardUrl }}" aria-label="{{ __('AgriMarket :portal dashboard', ['portal' => __($portalTitle)]) }}">
            <span class="admin-brand__logo"><img src="{{ asset('images/brand/logo.png') }}" alt="" width="1731" height="909"></span>
            <span class="admin-brand__text"><strong>AgriMarket</strong><small>{{ __($portalTitle) }}</small></span>
        </a>
        <button class="admin-icon-button admin-sidebar-toggle admin-sidebar-toggle--desktop" type="button" aria-label="{{ __('Collapse sidebar') }}" title="{{ __('Collapse sidebar') }}" aria-controls="admin-sidebar" aria-expanded="true" data-sidebar-toggle data-sidebar-toggle-desktop>
            <span class="sidebar-toggle__icon sidebar-toggle__icon--expanded"><x-admin.icon name="chevron-left" size="18" /></span>
            <span class="sidebar-toggle__icon sidebar-toggle__icon--collapsed"><x-admin.icon name="chevron-right" size="18" /></span>
        </button>
    </div>

    <nav class="admin-nav" aria-label="{{ $isFarmer ? 'Farmer' : 'Admin' }} sections">
        <div class="admin-nav-standalone">
            <x-admin.nav-item label="Dashboard" icon="dashboard" :href="$dashboardUrl" :active="request()->routeIs($isFarmer ? 'portal.farmer' : 'portal.admin')" />
        </div>

        @if ($isFarmer)
            <x-admin.nav-group id="farmer-workspace" label="Farm Workspace" :active="true">
                <x-admin.nav-item label="Products" icon="product" :href="route('farmer.products.index')" :active="request()->routeIs('farmer.products.*')" />
                <x-admin.nav-item label="Inventory" icon="product" :href="route('farmer.inventory.index')" :active="request()->routeIs('farmer.inventory.*')" />
                <x-admin.nav-item label="Orders" icon="order" :href="route('farmer.orders.index')" :active="request()->routeIs('farmer.orders.*')" />
                <x-admin.nav-item label="Sales Reports" icon="dashboard" :href="route('farmer.sales-reports.index')" :active="request()->routeIs('farmer.sales-reports.*')" />
            </x-admin.nav-group>
        @else
        <x-admin.nav-group id="user-management" label="User Management">
            <x-admin.nav-item label="Customers" icon="users" :href="route('admin.customers.index')" :active="request()->routeIs('admin.customers.*')" />
            <x-admin.nav-item label="Farmers" icon="farmer" :href="route('admin.farmers.index')" :active="request()->routeIs('admin.farmers.*')" />
            <x-admin.nav-item label="Delivery Agents" icon="delivery" :href="route('admin.delivery-agents.index')" :active="request()->routeIs('admin.delivery-agents.*')" />
        </x-admin.nav-group>

        <x-admin.nav-group id="catalog" label="Catalog" :active="request()->routeIs('admin.categories.*', 'admin.products.*')">
            <x-admin.nav-item label="Categories" icon="category" :href="route('admin.categories.index')" :active="request()->routeIs('admin.categories.*')" />
            <x-admin.nav-item label="Products" icon="product" :href="route('admin.products.index')" :active="request()->routeIs('admin.products.*')" />
        </x-admin.nav-group>

        <x-admin.nav-group id="operations" label="Operations">
            <x-admin.nav-item label="Orders" icon="order" :href="route('admin.orders.index')" :active="request()->routeIs('admin.orders.*')" />
            <x-admin.nav-item label="Payments" icon="payment" :href="route('admin.payments.index')" :active="request()->routeIs('admin.payments.*')" />
            <x-admin.nav-item label="Deliveries" icon="delivery" :href="route('admin.deliveries.index')" :active="request()->routeIs('admin.deliveries.*')" />
        </x-admin.nav-group>
        <x-admin.nav-group id="analytics" label="Analytics" :active="request()->routeIs('admin.reports.*')">
            <x-admin.nav-item label="Reports" icon="chart" :href="route('admin.reports.index')" :active="request()->routeIs('admin.reports.*')" />
        </x-admin.nav-group>
        <x-admin.nav-group id="support" label="Support" :active="request()->routeIs('admin.feedback.*', 'admin.contact-inquiries.*')">
            <x-admin.nav-item label="Contact Inquiries" icon="mail" :href="route('admin.contact-inquiries.index')" :active="request()->routeIs('admin.contact-inquiries.*')" :badge="\Illuminate\Support\Facades\Schema::hasTable('contact_messages') ? \App\Models\ContactMessage::whereNull('read_at')->count() : 0" />
            <x-admin.nav-item label="Customer Feedback" icon="star" :href="route('admin.feedback.index')" :active="request()->routeIs('admin.feedback.*')" />
        </x-admin.nav-group>
        @endif
    </nav>
</aside>
