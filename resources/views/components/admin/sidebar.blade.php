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
        <div class="admin-nav-standalone">
            <x-admin.nav-item label="Dashboard" icon="dashboard" :href="route('portal.admin')" :active="request()->routeIs('portal.admin')" />
        </div>

        <x-admin.nav-group id="user-management" label="User Management">
            <x-admin.nav-item label="All Accounts" icon="users" :href="route('admin.users.index')" :active="request()->routeIs('admin.users.index', 'admin.users.show') && ! request()->boolean('role_view')" />
            <x-admin.nav-item label="Customers" icon="users" :href="route('admin.users.index', ['role' => \App\Models\User::ROLE_CUSTOMER, 'role_view' => 1])" :active="request()->routeIs('admin.users.*') && request()->boolean('role_view') && request()->query('role') === \App\Models\User::ROLE_CUSTOMER" />
            <x-admin.nav-item label="Farmers" icon="farmer" :href="route('admin.users.index', ['role' => \App\Models\User::ROLE_FARMER, 'role_view' => 1])" :active="request()->routeIs('admin.users.*') && request()->boolean('role_view') && request()->query('role') === \App\Models\User::ROLE_FARMER" />
            <x-admin.nav-item label="Farmer KYC" icon="kyc" :disabled="true" />
            <x-admin.nav-item label="Delivery Agents" icon="delivery" :href="route('admin.users.index', ['role' => \App\Models\User::ROLE_DELIVERY_AGENT, 'role_view' => 1])" :active="request()->routeIs('admin.delivery-agents.*') || (request()->routeIs('admin.users.*') && request()->boolean('role_view') && request()->query('role') === \App\Models\User::ROLE_DELIVERY_AGENT)" />
        </x-admin.nav-group>

        <x-admin.nav-group id="catalog" label="Catalog" :active="request()->routeIs('admin.categories.*')">
            <x-admin.nav-item label="Categories" icon="category" :href="route('admin.categories.index')" :active="request()->routeIs('admin.categories.*')" />
            <x-admin.nav-item label="Products" icon="product" :disabled="true" />
        </x-admin.nav-group>

        <x-admin.nav-group id="operations" label="Operations">
            <x-admin.nav-item label="Orders" icon="order" :disabled="true" />
            <x-admin.nav-item label="Payments & Refunds" icon="payment" :disabled="true" accessible-label="Payments and Refunds — unavailable" />
            <x-admin.nav-item label="Delivery Assignments" icon="assignment" :disabled="true" />
        </x-admin.nav-group>
    </nav>
</aside>
