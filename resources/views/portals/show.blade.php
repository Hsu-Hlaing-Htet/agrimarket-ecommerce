@extends('layouts.portal')

@section('portal-content')
    <header class="portal-welcome">
        <div>
            <p class="eyebrow">{{ $portal['title'] }}</p>
            <h1>{{ $portal['greeting'] }}, {{ $user->first_name }}.</h1>
            <p>{{ $portal['description'] }}</p>
        </div>
        <span class="portal-role-badge">{{ str_replace('_', ' ', ucfirst(strtolower($user->role))) }}</span>
    </header>

    @if ($user->role === 'FARMER' && ! $user->selling_enabled)
        <section class="portal-callout portal-callout--gold" aria-label="Farmer selling eligibility">
            <div><strong>{{ __('Selling is not enabled') }}</strong><p>{{ __('Farmer selling access requires KYC approval and Admin permission. Those workflows are not implemented yet.') }}</p></div>
        </section>
    @endif

    <section class="portal-feature-card" aria-labelledby="portal-ready-title">
        <div class="portal-feature-card__icon" aria-hidden="true">{{ $portal['key'] === 'delivery-agent' ? '↗' : '✳' }}</div>
        <div><p class="eyebrow">{{ __('Foundation only') }}</p><h2 id="portal-ready-title">{{ __('Your portal is ready to grow') }}</h2><p>{{ __('No dashboard statistics or business actions are shown until the corresponding database and workflow features are implemented.') }}</p></div>
        <a class="button button--primary" href="{{ $portal['next_url'] }}">{{ $portal['next'] }}</a>
    </section>

    <section class="portal-progress" aria-labelledby="portal-links-title">
        <div class="section-heading"><div><p class="eyebrow">{{ __('Portal navigation') }}</p><h2 id="portal-links-title">{{ __('Available and upcoming') }}</h2></div></div>
        <p>Upcoming items are visible for orientation but disabled; they do not lead to incomplete operations.</p>
        <a class="portal-profile-link" href="{{ route('account.show') }}">{{ __('Manage account and profile →') }}</a>
    </section>

    <x-notification-placeholder />
@endsection
