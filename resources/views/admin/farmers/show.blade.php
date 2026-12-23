@extends('layouts.admin', ['pageTitle' => 'Farmer Details', 'breadcrumbs' => ['Admin', 'Farmers', 'Farmer Details']])
@section('content')
@php
    $submission = $farmer->latestKycSubmission;
    $farm = $submission?->farm_snapshot ?? $farmer->farmerProfile?->toArray() ?? [];
    $actions = [];
    if ($submission?->status === 'PENDING') $actions = ['approve' => 'Approve Registration', 'reject' => 'Reject Registration'];
    if ($farmer->isActive()) $actions['ban'] = 'Ban Account';
    elseif ($farmer->account_status === \App\Models\User::STATUS_BANNED) $actions['unban'] = 'Unban Account';
@endphp
<div class="admin-user-detail-page">
<x-back-button :href="route('admin.farmers.index', $list)" data-farmer-link />
<x-admin.page-heading title="{{ __('Farmer Details') }}">
    @foreach ($actions as $action => $label)
        @if (in_array($action, ['ban', 'unban'], true))
        <x-button type="button" variant="quiet" :data-dialog-open="'farmer-'.$action">
            <x-admin.icon :name="$action === 'ban' ? 'user-minus' : 'user-check'" size="18" /> {{ $label }}
        </x-button>
        @endif
    @endforeach
</x-admin.page-heading>
<x-form-errors />
<article class="admin-card admin-user-detail-card">
    <header class="admin-profile-heading">
        <x-portal.avatar :user="$farmer" />
        <div><h2>{{ $farmer->full_name }}</h2><p>Farmer ID: {{ $farmer->id }}</p><div class="admin-profile-heading__meta"><x-admin.status-badge :status="$farmer->account_status" /> @if ($submission)<x-admin.status-badge :status="$submission->status" />@else <span>{{ __('No application submitted') }}</span>@endif</div></div>
    </header>
    <section class="admin-user-section"><h2>{{ __('Personal Information') }}</h2><dl class="admin-user-details">
        @foreach (['first_name' => 'First Name', 'last_name' => 'Last Name', 'gender' => 'Gender', 'email' => 'Email', 'phone' => 'Phone Number', 'township' => 'Township'] as $field => $label)
            <div><dt>{{ $label }}</dt><dd>{{ $farmer->$field ?: '—' }}</dd></div>
        @endforeach
        <div><dt>{{ __('Date of Birth') }}</dt><dd>{{ $farmer->date_of_birth?->format('d/m/Y') ?? '—' }}</dd></div>
        <div><dt>{{ __('NRC') }}</dt><dd>{{ $submission?->nrc_number ?? $farmer->nrc ?? '—' }}</dd></div>
        <div><dt>{{ __('State / Region') }}</dt><dd>{{ \App\Support\FarmerRegistration::locations()[$farmer->state_region ?? '']['name'] ?? '—' }}</dd></div>
        <div class="admin-user-details__wide"><dt>{{ __('Registered / Pickup Address') }}</dt><dd>{{ $farmer->address ?: '—' }}</dd></div>
    </dl></section>
    <section class="admin-user-section"><h2>{{ __('Farm Information') }}</h2><dl class="admin-user-details">
        @foreach (['farm_name' => 'Farm Name', 'farm_size_acres' => 'Farm Size (acres)', 'farm_type' => 'Farm Type', 'ownership_type' => 'Ownership Type'] as $field => $label)
            <div><dt>{{ $label }}</dt><dd>{{ $farm[$field] ?? '—' }}</dd></div>
        @endforeach
        <div><dt>{{ __('Main Agricultural Products') }}</dt><dd>{{ implode(', ', $farm['main_products'] ?? []) ?: '—' }}</dd></div>
        <div class="admin-user-details__wide"><dt>{{ __('Farm Description') }}</dt><dd>{{ $farm['description'] ?? '—' }}</dd></div>
    </dl></section>
    <section class="admin-user-section"><h2>{{ __('KYC Documents') }}</h2>
        <x-kyc.document-cards :submission="$submission" :nrc-available="$nrcAvailable" :photo-available="$photoAvailable" :nrc-page-count="$nrcPageCount" :nrc-url="$submission ? route('admin.farmers.document', [$farmer, $submission, 'nrc']) : null" :photo-url="$submission ? route('admin.farmers.document', [$farmer, $submission, 'photo']) : null" />
    </section>
    <section class="admin-user-section"><h2>{{ __('Registration Information') }}</h2><dl class="admin-user-details">
        <div><dt>{{ __('Registration Date') }}</dt><dd>{{ $farmer->created_at->format('d/m/y H:i') }}</dd></div>
        <div><dt>{{ __('Verification Status') }}</dt><dd>{{ $submission?->status ?? 'Not submitted' }}</dd></div>
        <div><dt>{{ __('Reviewed Date') }}</dt><dd>{{ $submission?->reviewed_at?->format('d/m/y H:i') ?? '—' }}</dd></div>
        <div><dt>{{ __('Reviewed By') }}</dt><dd>{{ $submission?->reviewer?->full_name ?? '—' }}</dd></div>
        <div><dt>{{ __('Email Verification') }}</dt><dd>{{ $farmer->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
        <div><dt>{{ __('Selling Eligibility') }}</dt><dd>{{ $farmer->canSell() ? 'Eligible' : 'Not eligible' }}</dd></div>
        <div><dt>{{ __('Updated At') }}</dt><dd>{{ $farmer->updated_at->format('d/m/y H:i') }}</dd></div>
        <div class="admin-user-details__wide"><dt>{{ __('Rejection Reason') }}</dt><dd>{{ $submission?->rejection_reason ?: '—' }}</dd></div>
    </dl></section>
    @if ($farmer->farmerAccountActions->isNotEmpty())
    <section class="admin-user-section"><h2>{{ __('Account History') }}</h2>
        <ol class="farmer-account-history">
        @foreach ($farmer->farmerAccountActions->sortByDesc('id') as $history)
            <li class="farmer-account-history__item">
                <span class="farmer-account-history__icon"><x-admin.icon :name="match ($history->action) { 'ban', 'suspend' => 'user-minus', 'unban', 'reactivate' => 'user-check', default => 'clock' }" size="18" /></span>
                <div class="farmer-account-history__content">
                    <h3>{{ match ($history->action) { 'ban' => 'Account Banned', 'unban' => 'Account Unbanned', default => str($history->action)->replace('_', ' ')->title() } }}</h3>
                    <p>{{ match ($history->reason) { 'Repeated false farm information after an earlier warning (demo).' => 'Repeated inconsistencies in farm registration information after a prior warning.', 'Appeal accepted after review (demo).' => 'Account access restored after reviewing the appeal.', default => $history->reason ?: '—' } }}</p>
                </div>
                <time datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->format('d M Y, H:i') }}</time>
            </li>
        @endforeach
        </ol>
    </section>
    @endif
    @if ($submission?->status === 'PENDING')
        <div class="farmer-registration-actions" aria-label="{{ __('Registration decisions') }}">
            <x-button type="button" variant="quiet" class="farmer-registration-actions__reject" data-dialog-open="farmer-reject">{{ __('Reject') }}</x-button>
            <x-button type="button" variant="quiet" class="farmer-registration-actions__accept" data-dialog-open="farmer-approve">{{ __('Accept') }}</x-button>
        </div>
    @endif
</article>
</div>
<x-kyc.document-preview-modal />
@foreach ($actions as $action => $label)
<x-modal :id="'farmer-'.$action" :title="$label" :description="$action === 'unban' ? 'Restore account access? Selling still requires approved KYC and selling permission.' : 'Confirm this action for '.$farmer->full_name.'.'">
    <form method="POST" action="{{ route('admin.farmers.update', $farmer) }}" class="form-stack" data-farmer-action>
        @csrf @method('PATCH')
        <input type="hidden" name="action" value="{{ $action }}"><input type="hidden" name="submission_id" value="{{ $submission?->id }}"><input type="hidden" name="expected_status" value="{{ $farmer->account_status }}">
        @if (in_array($action, ['reject', 'ban']))<div class="form-field"><label for="reason-{{ $action }}">{{ __('Reason *') }}</label><textarea id="reason-{{ $action }}" name="reason" required maxlength="2000"></textarea></div>@endif
        <p role="alert" data-farmer-error hidden></p>
        <div class="farmer-actions"><x-button type="submit">{{ match ($action) { 'approve' => 'Accept', 'reject' => 'Reject', default => $label } }}</x-button><x-button type="button" variant="quiet" data-dialog-close>{{ __('Cancel') }}</x-button></div>
    </form>
</x-modal>
@endforeach
@endsection
