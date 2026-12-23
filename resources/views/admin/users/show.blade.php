@extends('layouts.admin', ['pageTitle' => 'Account Details', 'breadcrumbs' => ['Admin', $listTitle, 'Account Details']])

@section('content')
    @php
        $role = str($user->role)->lower()->replace('_', ' ')->title();
    @endphp
    <div class="admin-user-detail-page">
    <x-back-button :href="route($managementRoute.'.index', $list)" />
    <x-admin.page-heading title="{{ __('Account Details') }}">
        @if ($user->role === \App\Models\User::ROLE_DELIVERY_AGENT)
            <x-button :href="route('admin.delivery-agents.edit', $user)" variant="quiet"><x-admin.icon name="edit" size="18" /> {{ __('Edit') }}</x-button>
        @endif
        @include('admin.users._access', ['dialog' => false, 'labeled' => true])
    </x-admin.page-heading>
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
    </header>

    <section class="admin-user-section">
        <h2>{{ __('Personal Information') }}</h2>
        <dl class="admin-user-details">
            <div><dt>{{ __('First Name') }}</dt><dd>{{ $user->first_name ?: '—' }}</dd></div>
            <div><dt>{{ __('Last Name') }}</dt><dd>{{ $user->last_name ?: '—' }}</dd></div>
            <div><dt>{{ __('Gender') }}</dt><dd>{{ $user->gender ? ucfirst(strtolower($user->gender)) : '—' }}</dd></div>
            <div><dt>{{ __('Email') }}</dt><dd>{{ $user->email ?: '—' }}</dd></div>
            <div><dt>{{ __('Phone Number') }}</dt><dd>{{ $user->phone ?: '—' }}</dd></div>
            <div><dt>{{ __('Date of Birth') }}</dt><dd>{{ $user->date_of_birth?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>{{ __('NRC') }}</dt><dd>{{ $user->nrc ?: '—' }}</dd></div>
            @if ($user->hasRole('CUSTOMER', 'FARMER'))
                <div><dt>{{ __('State / Region') }}</dt><dd>{{ \App\Support\FarmerRegistration::locations()[$user->state_region ?? '']['name'] ?? '—' }}</dd></div>
            @endif
            @if ($user->township)
                <div><dt>{{ __('Township') }}</dt><dd>{{ $user->township }}</dd></div>
            @endif
            <div class="admin-user-details__wide"><dt>{{ __('Address') }}</dt><dd>{{ $user->address ?: '—' }}</dd></div>
        </dl>
    </section>

    <section class="admin-user-section">
        <h2>{{ __('Account Information') }}</h2>
        <dl class="admin-user-details">
            <div><dt>{{ __('Email Verification Status') }}</dt><dd>{{ $user->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
            <div><dt>{{ __('Created At') }}</dt><dd>{{ $user->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '—' }}</dd></div>
            <div><dt>{{ __('Updated At') }}</dt><dd>{{ $user->updated_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '—' }}</dd></div>
        </dl>
    </section>
    </article>
    </div>
    @include('admin.users._access', ['dialog' => true])
@endsection
