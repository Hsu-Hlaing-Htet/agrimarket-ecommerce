@php
    $roleLabels = [
        \App\Models\User::ROLE_CUSTOMER => 'Customer',
        \App\Models\User::ROLE_FARMER => 'Farmer',
        \App\Models\User::ROLE_DELIVERY_AGENT => 'Delivery Agent',
    ];
    $roleSpecificRole = $roleSpecificView ? ($filters['role'] ?? null) : null;
    $managementTitle = match ($roleSpecificRole) {
        \App\Models\User::ROLE_CUSTOMER => 'Customers',
        \App\Models\User::ROLE_FARMER => 'Farmers',
        \App\Models\User::ROLE_DELIVERY_AGENT => 'Delivery Agents',
        default => 'User Management',
    };
    $pageDescription = $roleSpecificRole === null
        ? 'Review accounts and manage access for customers, farmers, and delivery agents.'
        : 'Review and manage '.$roleLabels[$roleSpecificRole].' accounts.';
    $canProvisionDeliveryAgents = $roleSpecificView
        && $roleSpecificRole === \App\Models\User::ROLE_DELIVERY_AGENT;
@endphp

@extends('layouts.admin', ['pageTitle' => $managementTitle, 'breadcrumbs' => ['Admin', $managementTitle]])

@section('content')
    <x-admin.page-heading :title="$managementTitle" :description="$pageDescription">
        @if ($canProvisionDeliveryAgents)
            <x-button :href="route('admin.delivery-agents.create')">
                <span class="admin-button-icon" aria-hidden="true">+</span> Create
            </x-button>
        @endif
    </x-admin.page-heading>

    <section class="admin-card" aria-label="{{ $roleSpecificRole ? $roleLabels[$roleSpecificRole].' accounts' : 'User accounts' }}">
        <x-admin.data-table
            :from="$users->firstItem()"
            :to="$users->lastItem()"
            :total="$users->total()"
            :per-page="$users->perPage()"
            :selectable="false"
        >
            <x-slot:toolbar>
                <form class="admin-table-toolbar" method="GET" action="{{ route('admin.users.index') }}" aria-label="Search and filter users" data-table-filter-form>
                    <div class="admin-table-toolbar__search">
                        <label class="sr-only" for="user-search">Search users</label>
                        <div class="admin-search-field">
                            <x-admin.icon name="search" size="18" />
                            <input id="user-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, email, or phone" maxlength="120" data-table-search>
                        </div>
                    </div>

                    <div class="admin-table-toolbar__actions">
                        @if (! $roleSpecificView)
                            <x-admin.dropdown-select
                                id="user-role"
                                name="role"
                                label="Filter by role"
                                :value="$filters['role'] ?? ''"
                                :options="[
                                    ['value' => '', 'label' => 'All roles'],
                                    ['value' => \App\Models\User::ROLE_CUSTOMER, 'label' => 'Customers'],
                                    ['value' => \App\Models\User::ROLE_FARMER, 'label' => 'Farmers'],
                                    ['value' => \App\Models\User::ROLE_DELIVERY_AGENT, 'label' => 'Delivery Agents'],
                                ]"
                            />
                        @endif
                        <x-admin.dropdown-select
                            id="user-status"
                            name="status"
                            label="Filter by account status"
                            :value="$filters['status'] ?? ''"
                            :options="[
                                ['value' => '', 'label' => 'All statuses'],
                                ['value' => \App\Models\User::STATUS_ACTIVE, 'label' => 'Active'],
                                ...($roleSpecificRole === 'CUSTOMER' ? [] : [['value' => 'SUSPENDED', 'label' => 'Deactivated']]),
                                ...($roleSpecificRole === 'DELIVERY_AGENT' ? [] : [['value' => 'BANNED', 'label' => 'Banned']]),
                            ]"
                        />
                        <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters">
                            <x-admin.icon name="filter" size="18" />
                        </x-button>
                        <x-button
                            variant="quiet"
                            class="admin-toolbar-icon"
                            title="Reset filters"
                            aria-label="Reset filters"
                            :href="route('admin.users.index')"
                            data-table-clear-filters
                        ><x-admin.icon name="refresh" size="18" /></x-button>
                    </div>
                </form>
            </x-slot:toolbar>

            <x-slot:pagination>@if ($users->total() > 0) {{ $users->links() }} @endif</x-slot:pagination>

            @if ($users->isEmpty())
                <div class="admin-table-empty">
                    <x-empty-state
                        :title="$users->total() === 0
                            ? ($roleSpecificRole ? 'No matching '.$roleLabels[$roleSpecificRole].' accounts' : 'No matching accounts')
                            : 'No accounts on this page'"
                        :message="$users->total() === 0
                            ? ($canProvisionDeliveryAgents
                                ? 'Try a different search or filter. Delivery Agent accounts can be provisioned by an Admin.'
                                : 'Try a different search or status filter.')
                            : 'Use the pagination controls to review other accounts.'"
                    >
                        @if ($users->total() === 0 && $canProvisionDeliveryAgents)
                            <x-button :href="route('admin.delivery-agents.create')">Add a Delivery Agent</x-button>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <table class="ui-table admin-data-table__table admin-user-table" data-admin-table data-row-number-start="{{ $users->firstItem() ?? 1 }}">
                    <thead>
                        <tr>
                            <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                            <x-admin.table-heading label="Full Name" column="name" min-width="154" default-sort="asc" />
                            <x-admin.table-heading label="Email" column="email" min-width="190" />
                            <x-admin.table-heading label="Phone Number" column="phone" min-width="126" />
                            <x-admin.table-heading label="Gender" column="gender" min-width="100" />
                            @if (! $roleSpecificView)
                                <x-admin.table-heading label="Role" column="role" min-width="124" />
                            @endif
                            <x-admin.table-heading label="Status" column="status" min-width="120" />
                            @if($roleSpecificRole === null || $roleSpecificRole === \App\Models\User::ROLE_DELIVERY_AGENT)
                                <x-admin.table-heading label="Availability" column="availability" :sortable="false" min-width="120" />
                            @endif
                            <x-admin.table-heading label="Updated" column="updated" type="number" min-width="112" />
                            <x-admin.table-heading label="Actions" column="actions" :sortable="false" :resizable="false" min-width="100" />
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php
                                $fullName = $user->full_name;
                                $updatedAt = $user->updated_at->copy()->setTimezone(config('app.timezone'));
                            @endphp
                            <tr data-user-detail-row>
                                <td class="admin-data-table__row-number" data-table-row-number>{{ $users->firstItem() + $loop->index }}</td>
                                <th scope="row" data-sort-value="{{ $fullName }}"><a data-user-detail-link href="{{ route('admin.users.show', ['user' => $user, ...$filters, 'page' => $users->currentPage()]) }}">{{ $fullName }}</a></th>
                                <td class="admin-user-email" data-sort-value="{{ $user->email }}">{{ $user->email }}</td>
                                <td data-sort-value="{{ $user->phone }}">{{ $user->phone ?: '—' }}</td>
                                <td data-sort-value="{{ $user->gender ?? '' }}">{{ $user->gender ? ucfirst(strtolower($user->gender)) : '—' }}</td>
                                @if (! $roleSpecificView)
                                    <td data-sort-value="{{ $user->role }}">{{ $roleLabels[$user->role] }}</td>
                                @endif
                                <td data-sort-value="{{ $user->account_status }}"><x-admin.status-badge :status="$user->account_status" /></td>
                                @if($roleSpecificRole === null || $roleSpecificRole === \App\Models\User::ROLE_DELIVERY_AGENT)
                                    <td>@if($user->role === \App\Models\User::ROLE_DELIVERY_AGENT)
                                        @php
                                            $availability = $user->account_status !== \App\Models\User::STATUS_ACTIVE || ! $user->is_online ? 'OFFLINE' : ($user->has_active_delivery ? 'BUSY' : 'ONLINE');
                                        @endphp
                                        <span data-agent-availability="{{ $user->id }}"><x-admin.status-badge :status="$availability" /></span>
                                    @else — @endif</td>
                                @endif
                                <td data-sort-value="{{ $updatedAt->getTimestamp() }}"><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                                <td>
                                    <div class="admin-user-row-actions" data-no-row-dialog>
                                        @if ($canProvisionDeliveryAgents && $user->role === \App\Models\User::ROLE_DELIVERY_AGENT)
                                            <a class="admin-table-action" href="{{ route('admin.delivery-agents.edit', $user) }}" aria-label="Edit {{ $fullName }}" title="Edit delivery agent">
                                                <x-admin.icon name="edit" size="18" />
                                            </a>
                                        @endif
                                        @include('admin.users._access', ['dialog' => false])
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @foreach ($users as $user)
                @include('admin.users._access', ['dialog' => true, 'list' => $filters])
            @endforeach
        </x-admin.data-table>
    </section>
@endsection
