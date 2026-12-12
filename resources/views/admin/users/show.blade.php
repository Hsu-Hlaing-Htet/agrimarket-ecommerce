@extends('layouts.admin', ['pageTitle' => 'Account Details', 'breadcrumbs' => ['Admin', $listTitle, 'Account Details']])

@section('content')
    @php($role = str($user->role)->lower()->replace('_', ' ')->title())
    <div class="admin-user-detail-page">
    <x-admin.page-heading title="Account Details" />
    <x-button variant="quiet" :href="route('admin.users.index', $list)">
        <x-admin.icon name="chevron-left" size="16" /> Back
    </x-button>
    <article class="admin-card admin-user-detail-card">
    <header class="admin-profile-heading">
        <x-portal.avatar :user="$user" />
        <div>
            <h2>{{ $user->full_name }}</h2>
            <div class="admin-profile-heading__meta">{{ $role }} <x-admin.status-badge :status="$user->account_status" /></div>
        </div>
        <div class="admin-user-row-actions admin-profile-actions">
            @if ($user->role === \App\Models\User::ROLE_DELIVERY_AGENT && ($list['role_view'] ?? false))
                <a class="admin-table-action" href="{{ route('admin.delivery-agents.edit', $user) }}" aria-label="Edit {{ $user->full_name }}" title="Edit delivery agent"><x-admin.icon name="edit" size="18" /></a>
            @endif
            @if ($user->account_status === \App\Models\User::STATUS_ACTIVE)
                <button class="admin-table-action admin-user-row-actions__deactivate" type="button" data-dialog-open="user-deactivate" aria-label="Deactivate {{ $user->full_name }}" title="Deactivate account"><x-admin.icon name="user-minus" size="18" /></button>
            @else
                <form method="POST" action="{{ route('admin.users.status', $user) }}" data-modal-form>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="ACTIVE">
                    @include('admin.users._status-list-filters')
                    <button class="admin-table-action" type="submit" aria-label="Activate {{ $user->full_name }}" title="Activate account" data-modal-submit><x-admin.icon name="user-check" size="18" /></button>
                </form>
            @endif
        </div>
    </header>

    <section class="admin-user-section">
        <h2>Personal Information</h2>
        <dl class="admin-user-details">
            <div><dt>First Name</dt><dd>{{ $user->first_name ?: '—' }}</dd></div>
            <div><dt>Last Name</dt><dd>{{ $user->last_name ?: '—' }}</dd></div>
            <div><dt>Gender</dt><dd>{{ $user->gender ? ucfirst(strtolower($user->gender)) : '—' }}</dd></div>
            <div><dt>Email</dt><dd>{{ $user->email ?: '—' }}</dd></div>
            <div><dt>Phone Number</dt><dd>{{ $user->phone ?: '—' }}</dd></div>
            <div><dt>Date of Birth</dt><dd>{{ $user->date_of_birth?->format('d/m/y') ?? '—' }}</dd></div>
            <div><dt>NRC</dt><dd>{{ $user->nrc ?: '—' }}</dd></div>
            @if ($user->township)
                <div><dt>Township</dt><dd>{{ $user->township }}</dd></div>
            @endif
            <div class="admin-user-details__wide"><dt>Address</dt><dd>{{ $user->address ?: '—' }}</dd></div>
        </dl>
    </section>

    <section class="admin-user-section">
        <h2>Account Information</h2>
        <dl class="admin-user-details">
            <div><dt>Email Verification Status</dt><dd>{{ $user->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
            <div><dt>Created At</dt><dd>{{ $user->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '—' }}</dd></div>
            <div><dt>Updated At</dt><dd>{{ $user->updated_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '—' }}</dd></div>
        </dl>
    </section>
    </article>
    </div>
    @if ($user->account_status === \App\Models\User::STATUS_ACTIVE)
        <x-modal id="user-deactivate" title="Deactivate Account" :description="'Suspend access for '.$user->full_name.'.'">
            <div class="admin-user-confirmation">
                <span class="toast__icon admin-user-confirmation__icon" aria-hidden="true"><x-toast-icon variant="warning" /></span>
                <p>This account will remain in the system and can be reactivated later. The user will be signed out on their next protected request.</p>
            </div>
            <form method="POST" action="{{ route('admin.users.status', $user) }}" class="admin-user-modal-actions" data-modal-form>
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="SUSPENDED">
                @include('admin.users._status-list-filters')
                <x-button type="submit" data-modal-submit data-modal-loading-text="Deactivating..."><span data-modal-submit-label>Deactivate</span></x-button>
                <x-button type="button" variant="quiet" data-dialog-close>Cancel</x-button>
            </form>
        </x-modal>
    @endif
@endsection
