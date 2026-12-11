<aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation" data-admin-sidebar>
    <div class="admin-brand-header">
        <a class="admin-brand" href="{{ route('portal.admin') }}" aria-label="AgriMarket Admin Panel dashboard">
            <span class="admin-brand__logo"><img src="{{ asset('images/brand/logo.png') }}" alt="" width="1731" height="909"></span>
            <span class="admin-brand__text"><strong>AgriMarket</strong><small>Admin Panel</small></span>
        </a>
        <button class="admin-icon-button admin-sidebar-toggle admin-sidebar-toggle--desktop" type="button" aria-label="Collapse sidebar" title="Collapse sidebar" aria-controls="admin-sidebar" aria-expanded="true" data-sidebar-toggle data-sidebar-toggle-desktop>
            <span class="sidebar-toggle__icon sidebar-toggle__icon--expanded"><x-admin.icon name="chevron-left" size="18" /></span>
            <span class="sidebar-toggle__icon sidebar-toggle__icon--collapsed"><x-admin.icon name="chevron-right" size="18" /></span>
        </button>
    </div>

    <nav class="admin-nav" aria-label="Admin sections">
        <div class="admin-nav-group">
            <p class="admin-nav-group__label">Main</p>
            <a class="admin-nav-item {{ request()->routeIs('portal.admin') ? 'admin-nav-item--active' : '' }}" href="{{ route('portal.admin') }}" aria-label="Dashboard" data-sidebar-tooltip="Dashboard">
                <x-admin.icon name="dashboard" /><span class="admin-nav-item__label">Dashboard</span>
            </a>
            <span class="admin-nav-item admin-nav-item--disabled" aria-disabled="true" aria-label="Customers — unavailable" data-sidebar-tooltip="Customers — unavailable">
                <x-admin.icon name="users" /><span class="admin-nav-item__label">Customers</span>
            </span>
            <span class="admin-nav-item admin-nav-item--disabled" aria-disabled="true" aria-label="Farmers — unavailable" data-sidebar-tooltip="Farmers — unavailable">
                <x-admin.icon name="farmer" /><span class="admin-nav-item__label">Farmers</span>
            </span>
            <span class="admin-nav-item admin-nav-item--disabled" aria-disabled="true" aria-label="Farmer KYC — unavailable" data-sidebar-tooltip="Farmer KYC — unavailable">
                <x-admin.icon name="kyc" /><span class="admin-nav-item__label">Farmer KYC</span>
            </span>
            <span class="admin-nav-item admin-nav-item--disabled" aria-disabled="true" aria-label="Delivery Agents — unavailable" data-sidebar-tooltip="Delivery Agents — unavailable">
                <x-admin.icon name="delivery" /><span class="admin-nav-item__label">Delivery Agents</span>
            </span>
        </div>

        <div class="admin-nav-group">
            <p class="admin-nav-group__label">Catalog</p>
            <a class="admin-nav-item {{ request()->routeIs('admin.categories.*') ? 'admin-nav-item--active' : '' }}" href="{{ route('admin.categories.index') }}" aria-label="Categories" data-sidebar-tooltip="Categories">
                <x-admin.icon name="category" /><span class="admin-nav-item__label">Categories</span>
            </a>
            <span class="admin-nav-item admin-nav-item--disabled" aria-disabled="true" aria-label="Products — unavailable" data-sidebar-tooltip="Products — unavailable">
                <x-admin.icon name="product" /><span class="admin-nav-item__label">Products</span>
            </span>
        </div>

        <div class="admin-nav-group">
            <p class="admin-nav-group__label">Operations</p>
            <span class="admin-nav-item admin-nav-item--disabled" aria-disabled="true" aria-label="Orders — unavailable" data-sidebar-tooltip="Orders — unavailable">
                <x-admin.icon name="order" /><span class="admin-nav-item__label">Orders</span>
            </span>
            <span class="admin-nav-item admin-nav-item--disabled" aria-disabled="true" aria-label="Payments and Refunds — unavailable" data-sidebar-tooltip="Payments and Refunds — unavailable">
                <x-admin.icon name="payment" /><span class="admin-nav-item__label">Payments &amp; Refunds</span>
            </span>
            <span class="admin-nav-item admin-nav-item--disabled" aria-disabled="true" aria-label="Delivery Assignments — unavailable" data-sidebar-tooltip="Delivery Assignments — unavailable">
                <x-admin.icon name="assignment" /><span class="admin-nav-item__label">Delivery Assignments</span>
            </span>
        </div>
    </nav>
</aside>
