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
    $agentModalContext = old('delivery_agent_modal_context');
    $createModalHasErrors = $errors->any() && $agentModalContext === 'create';
@endphp

@extends('layouts.admin', ['pageTitle' => $managementTitle, 'breadcrumbs' => ['Admin', $managementTitle]])

@section('content')
    <x-admin.page-heading :title="$managementTitle" :description="$pageDescription">
        @if ($canProvisionDeliveryAgents)
            <x-button type="button" data-dialog-open="delivery-agent-create-modal">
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
                <form class="admin-user-toolbar" method="GET" action="{{ route('admin.users.index') }}" aria-label="Search and filter users" data-table-filter-form>
                    <div class="admin-user-toolbar__search">
                        <label class="sr-only" for="user-search">Search users</label>
                        <div class="admin-search-field">
                            <x-admin.icon name="search" size="18" />
                            <input id="user-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search name, email, or phone" maxlength="120" data-table-search>
                        </div>
                    </div>

                    <div class="admin-user-toolbar__actions">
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
                        <x-button type="submit" variant="quiet">
                            <x-admin.icon name="filter" size="16" /> Filter
                        </x-button>
                        <a
                            class="admin-clear-filter"
                            href="{{ route('admin.users.index') }}"
                            data-table-clear-filters
                            @if (($filters['search'] ?? '') === '' && ($filters['status'] ?? '') === '' && ($roleSpecificView || ($filters['role'] ?? '') === '')) hidden @endif
                        >Clear</a>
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
                            <x-button type="button" data-dialog-open="delivery-agent-create-modal">Add a Delivery Agent</x-button>
                        @endif
                    </x-empty-state>
                </div>
            @else
                <table class="ui-table admin-data-table__table admin-user-table" data-admin-table data-row-number-start="{{ $users->firstItem() ?? 1 }}">
                    <thead>
                        <tr>
                            <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                            <x-admin.table-heading label="Name" column="name" min-width="154" default-sort="asc" />
                            <x-admin.table-heading label="Email" column="email" min-width="190" />
                            <x-admin.table-heading label="Phone" column="phone" min-width="126" />
                            @if (! $roleSpecificView)
                                <x-admin.table-heading label="Role" column="role" min-width="124" />
                            @endif
                            <x-admin.table-heading label="Status" column="status" min-width="120" />
                            <x-admin.table-heading label="Updated" column="updated" type="number" min-width="112" />
                            <x-admin.table-heading label="Actions" column="actions" :sortable="false" :resizable="false" min-width="190" />
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php
                                $fullName = $user->full_name;
                                $updatedAt = $user->updated_at->copy()->setTimezone(config('app.timezone'));
                                $viewModalId = 'user-details-'.$user->id;
                                $editModalId = 'delivery-agent-edit-'.$user->id;
                                $deactivateModalId = 'user-deactivate-'.$user->id;
                            @endphp
                            <tr
                                tabindex="0"
                                aria-haspopup="dialog"
                                aria-controls="{{ $viewModalId }}"
                                aria-label="Open account details for {{ $fullName }}"
                                data-row-dialog-open="{{ $viewModalId }}"
                            >
                                <td class="admin-data-table__row-number" data-table-row-number>{{ $users->firstItem() + $loop->index }}</td>
                                <th scope="row" data-sort-value="{{ $fullName }}">{{ $fullName }}</th>
                                <td class="admin-user-email" data-sort-value="{{ $user->email }}">{{ $user->email }}</td>
                                <td data-sort-value="{{ $user->phone }}">{{ $user->phone ?: '—' }}</td>
                                @if (! $roleSpecificView)
                                    <td data-sort-value="{{ $user->role }}">{{ $roleLabels[$user->role] }}</td>
                                @endif
                                <td data-sort-value="{{ $user->account_status }}"><x-admin.status-badge :status="$user->account_status" /></td>
                                <td data-sort-value="{{ $updatedAt->getTimestamp() }}"><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y') }}</time></td>
                                <td>
                                    <div class="admin-user-row-actions">
                                        @if ($canProvisionDeliveryAgents && $user->role === \App\Models\User::ROLE_DELIVERY_AGENT)
                                            <button class="admin-table-action" type="button" data-dialog-open="{{ $editModalId }}" aria-label="Edit {{ $fullName }}" title="Edit delivery agent">
                                                <x-admin.icon name="edit" size="16" /><span class="sr-only">Edit</span>
                                            </button>
                                        @endif
                                        @if ($user->account_status === \App\Models\User::STATUS_ACTIVE)
                                            <button class="admin-table-action admin-user-row-actions__deactivate" type="button" data-dialog-open="{{ $deactivateModalId }}" aria-label="Deactivate {{ $fullName }}" title="Deactivate account">
                                                Deactivate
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
                                                <button class="admin-table-action" type="submit" data-modal-submit data-modal-loading-text="Reactivating...">
                                                    <span data-modal-submit-label>Reactivate</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @if ($canProvisionDeliveryAgents)
                <x-modal
                    id="delivery-agent-create-modal"
                    title="Add Delivery Agent"
                    description="Create an account for an Admin-provisioned delivery agent."
                    :open-on-load="$createModalHasErrors"
                >
                    @include('admin.users._delivery-agent-form', [
                        'agent' => new \App\Models\User(),
                        'modalContext' => 'create',
                        'idPrefix' => 'delivery-agent-create',
                    ])
                </x-modal>
            @endif

            @foreach ($users as $user)
                @php
                    $fullName = $user->full_name;
                    $updatedAt = $user->updated_at->copy()->setTimezone(config('app.timezone'));
                    $createdAt = $user->created_at->copy()->setTimezone(config('app.timezone'));
                    $editModalHasErrors = $errors->any() && $agentModalContext === 'edit-'.$user->id;
                @endphp

                <x-modal
                    :id="'user-details-'.$user->id"
                    title="Account Details"
                    description="Review account information. Credentials and passwords are never displayed."
                >
                    <dl class="admin-user-details">
                        <div><dt>Name</dt><dd>{{ $fullName }}</dd></div>
                        <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                        <div><dt>Phone</dt><dd>{{ $user->phone ?: 'Not provided' }}</dd></div>
                        @if (! $roleSpecificView)
                            <div><dt>Role</dt><dd>{{ $roleLabels[$user->role] }}</dd></div>
                        @endif
                        <div><dt>Account status</dt><dd><x-admin.status-badge :status="$user->account_status" /></dd></div>
                        <div><dt>Email verification</dt><dd>{{ $user->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
                        @if ($user->address)
                            <div class="admin-user-details__wide"><dt>Address</dt><dd>{{ $user->address }}</dd></div>
                        @endif
                        @if ($user->township)
                            <div><dt>Township</dt><dd>{{ $user->township }}</dd></div>
                        @endif
                        <div><dt>Created</dt><dd><time datetime="{{ $createdAt->toAtomString() }}">{{ $createdAt->format('d M Y, H:i') }}</time></dd></div>
                        <div><dt>Last updated</dt><dd><time datetime="{{ $updatedAt->toAtomString() }}">{{ $updatedAt->format('d M Y, H:i') }}</time></dd></div>
                    </dl>
                    <div class="admin-user-modal-actions">
                        <x-button type="button" variant="quiet" data-dialog-close>Close</x-button>
                    </div>
                </x-modal>

                @if ($canProvisionDeliveryAgents && $user->role === \App\Models\User::ROLE_DELIVERY_AGENT)
                    <x-modal
                        :id="'delivery-agent-edit-'.$user->id"
                        title="Edit Delivery Agent"
                        :description="'Update account information for '.$fullName.'.'"
                        :open-on-load="$editModalHasErrors"
                    >
                        @include('admin.users._delivery-agent-form', [
                            'agent' => $user,
                            'modalContext' => 'edit-'.$user->id,
                            'idPrefix' => 'delivery-agent-edit-'.$user->id,
                        ])
                    </x-modal>
                @endif

                @if ($user->account_status === \App\Models\User::STATUS_ACTIVE)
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
