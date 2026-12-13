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
                                ['value' => \App\Models\User::STATUS_SUSPENDED, 'label' => 'Suspended'],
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

            <x-slot:pagination>
                @if ($users->total() > 0)
                    <div class="admin-pagination">{{ $users->links() }}</div>
                @endif
            </x-slot:pagination>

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
                            <x-admin.table-heading label="Updated" column="updated" type="number" min-width="112" />
                            <x-admin.table-heading label="Actions" column="actions" :sortable="false" :resizable="false" min-width="100" />
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php
                                $fullName = $user->full_name;
                                $updatedAt = $user->updated_at->copy()->setTimezone(config('app.timezone'));
                                $deactivateModalId = 'user-deactivate-'.$user->id;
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
                                <td data-sort-value="{{ $updatedAt->getTimestamp() }}"><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                                <td>
                                    <div class="admin-user-row-actions" data-no-row-dialog>
                                        @if ($canProvisionDeliveryAgents && $user->role === \App\Models\User::ROLE_DELIVERY_AGENT)
                                            <a class="admin-table-action" href="{{ route('admin.delivery-agents.edit', $user) }}" aria-label="Edit {{ $fullName }}" title="Edit delivery agent">
                                                <x-admin.icon name="edit" size="18" />
                                            </a>
                                        @endif
                                        @if ($user->role !== \App\Models\User::ROLE_FARMER)
                                            @if ($user->account_status === \App\Models\User::STATUS_ACTIVE)
                                                <button class="admin-table-action admin-user-row-actions__deactivate" type="button" data-dialog-open="{{ $deactivateModalId }}" aria-label="Deactivate {{ $fullName }}" title="Deactivate account">
                                                    <x-admin.icon name="user-minus" size="18" />
                                                </button>
                                            @else
                                                <form method="POST" action="{{ route('admin.users.status', $user) }}" data-modal-form>
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_ACTIVE }}">
                                                    <input type="hidden" name="search_filter" value="{{ $filters['search'] ?? '' }}">
                                                    <input type="hidden" name="role_filter" value="{{ $filters['role'] ?? '' }}">
                                                    @if ($roleSpecificView)
                                                        <input type="hidden" name="role_view_filter" value="1">
                                                    @endif
                                                    <input type="hidden" name="status_filter" value="{{ $filters['status'] ?? '' }}">
                                                    <button class="admin-table-action" type="submit" aria-label="Activate {{ $fullName }}" title="Activate account" data-modal-submit>
                                                        <x-admin.icon name="user-check" size="18" />
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @foreach ($users as $user)
                @php($fullName = $user->full_name)
                @if ($user->role !== \App\Models\User::ROLE_FARMER && $user->account_status === \App\Models\User::STATUS_ACTIVE)
                    <x-modal
                        :id="'user-deactivate-'.$user->id"
                        title="Deactivate Account"
                        :description="'Suspend access for '.$fullName.'.'"
                    >
                        <div class="admin-user-confirmation">
                            <span class="toast__icon admin-user-confirmation__icon" aria-hidden="true"><x-toast-icon variant="warning" /></span>
                            <p>This account will remain in the system and can be reactivated later. The user will be signed out on their next protected request.</p>
                        </div>
                        <form method="POST" action="{{ route('admin.users.status', $user) }}" class="admin-user-modal-actions" data-modal-form>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ \App\Models\User::STATUS_SUSPENDED }}">
                            <input type="hidden" name="search_filter" value="{{ $filters['search'] ?? '' }}">
                            <input type="hidden" name="role_filter" value="{{ $filters['role'] ?? '' }}">
                            @if ($roleSpecificView)
                                <input type="hidden" name="role_view_filter" value="1">
                            @endif
                            <input type="hidden" name="status_filter" value="{{ $filters['status'] ?? '' }}">
                            <x-button type="submit" data-modal-submit data-modal-loading-text="Deactivating...">
                                <span data-modal-submit-label>Deactivate</span>
                            </x-button>
                            <x-button type="button" variant="quiet" data-dialog-close>Cancel</x-button>
                        </form>
                    </x-modal>
                @endif
            @endforeach
        </x-admin.data-table>
    </section>
@endsection
