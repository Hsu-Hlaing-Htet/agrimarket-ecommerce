@extends('layouts.admin', ['pageTitle' => 'Account Details', 'breadcrumbs' => ['Admin', $listTitle, 'Account Details']])

@section('content')
    @php($role = str($user->role)->lower()->replace('_', ' ')->title())
    <div class="admin-user-detail-page">
    <x-back-button :href="route('admin.users.index', $list)" />
    <x-admin.page-heading title="Account Details" />
    <article class="admin-card admin-user-detail-card">
    <header class="admin-profile-heading">
        <x-portal.avatar :user="$user" />
        <div>
            <h2>{{ $user->full_name }}</h2>
            <div class="admin-profile-heading__meta">{{ $role }} <x-admin.status-badge :status="$user->account_status" />
                @if($user->role === \App\Models\User::ROLE_DELIVERY_AGENT)
                    @php
                        $availability = $user->account_status !== \App\Models\User::STATUS_ACTIVE || ! $user->is_online ? 'OFFLINE' : ($user->has_active_delivery ? 'BUSY' : 'ONLINE');
                    @endphp
                    <span data-agent-availability="{{ $user->id }}"><x-admin.status-badge :status="$availability" /></span>
                @endif
            </div>
        </div>
        <div class="admin-user-row-actions admin-profile-actions">
            @if ($user->role === \App\Models\User::ROLE_DELIVERY_AGENT && ($list['role_view'] ?? false))
                <a class="admin-table-action" href="{{ route('admin.delivery-agents.edit', $user) }}" aria-label="Edit {{ $user->full_name }}" title="Edit delivery agent"><x-admin.icon name="edit" size="18" /></a>
            @endif
            @include('admin.users._access', ['dialog' => false])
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
    @include('admin.users._access', ['dialog' => true])
@endsection
