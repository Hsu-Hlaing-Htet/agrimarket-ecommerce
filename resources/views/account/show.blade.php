@php
    $adminAccount = $user->hasRole('ADMIN');
    $accountLayout = $adminAccount ? 'layouts.admin' : 'layouts.app';
    $accountLayoutData = $adminAccount
        ? ['pageTitle' => 'My Account', 'breadcrumbs' => ['Admin', 'Account']]
        : [
            'title' => 'My account · AgriMarket',
            'portalTheme' => true,
            'portalTitle' => str_replace('_', ' ', ucfirst(strtolower($user->role))).' Portal',
        ];
@endphp

@extends($accountLayout, $accountLayoutData)

@section('content')
    <div class="page-shell account-shell">
        <section class="account-intro">
            <p class="brand-hero__eyebrow">My AgriMarket</p>
            <h1>Welcome, {{ $user->first_name }}.</h1>
            <p>Your account details and verification status.</p>
        </section>

        @if (! $user->hasVerifiedEmail())
            <div class="account-callout" role="status">
                <div><strong>Email not verified yet</strong><p>Checkout will require a verified email. Use the verification link we sent to {{ $user->email }}.</p></div>
                <a class="button button--quiet" href="{{ route('verification.notice') }}">Review verification</a>
            </div>
        @endif

        <section class="account-card" aria-labelledby="account-details-title">
            <div class="account-card__heading">
                <div><p class="eyebrow">Account overview</p><h2 id="account-details-title">Your details</h2></div>
                <div class="form-actions"><a class="button button--quiet" href="{{ route('portal.'.strtolower(str_replace('_', '-', $user->role))) }}">Open portal</a><a class="button button--quiet" href="{{ route('account.edit') }}">Edit profile</a></div>
            </div>
            <dl class="account-details">
                <div><dt>Name</dt><dd>{{ trim($user->first_name.' '.($user->last_name ?? '')) }}</dd></div>
                <div><dt>Account type</dt><dd>{{ str_replace('_', ' ', ucfirst(strtolower($user->role))) }}</dd></div>
                <div><dt>Email</dt><dd>{{ $user->email }} <span class="status-pill {{ $user->hasVerifiedEmail() ? 'status-pill--good' : 'status-pill--pending' }}">{{ $user->hasVerifiedEmail() ? 'Verified' : 'Verification needed' }}</span></dd></div>
                <div><dt>Phone</dt><dd>{{ $user->phone }}</dd></div>
                @if ($user->hasRole('CUSTOMER', 'FARMER'))
                    <div class="account-details__wide"><dt>Registration address</dt><dd>{{ $user->address }}<br>{{ $user->township }}</dd></div>
                @endif
                @if ($user->role === 'FARMER')
                    <div><dt>Selling access</dt><dd>{{ $user->selling_enabled ? 'Enabled' : 'Not enabled' }}</dd></div>
                @endif
            </dl>
        </section>
    </div>
@endsection
