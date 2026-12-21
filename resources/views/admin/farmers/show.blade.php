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
        <div><dt>{{ __('Date of Birth') }}</dt><dd>{{ $farmer->date_of_birth?->format('d/m/y') ?? '—' }}</dd></div>
        <div><dt>{{ __('NRC') }}</dt><dd>{{ $submission?->nrc_number ?? $farmer->nrc ?? '—' }}</dd></div>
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
        <div class="farmer-kyc-documents">
            @foreach (['NRC Front' => 1, 'NRC Back' => 2] as $label => $page)
                @if ($nrcAvailable && ($page === 1 || $nrcPageCount >= 2))
                    @php $url = route('admin.farmers.document', [$farmer, $submission, 'nrc']); @endphp
                    <button type="button" class="farmer-kyc-document" data-dialog-open="farmer-kyc-preview" data-kyc-preview-url="{{ $url }}" data-kyc-preview-type="pdf" data-kyc-preview-page="{{ $page }}" data-kyc-preview-title="{{ $label }}" aria-label="{{ __('Preview :document', ['document' => __($label)]) }}">
                        <span class="farmer-kyc-document__media"><iframe src="{{ $url }}#page={{ $page }}&toolbar=0&navpanes=0" title="{{ $label }} preview" loading="lazy" tabindex="-1" aria-hidden="true"></iframe></span>
                        <span class="farmer-kyc-document__label">{{ $label }} <x-admin.icon name="search" size="16" /></span>
                        <span class="farmer-kyc-document__hint">NRC PDF · Page {{ $page }}</span>
                    </button>
                @else
                    <div class="farmer-kyc-document farmer-kyc-document--missing"><span class="farmer-kyc-document__media"><x-admin.icon name="folder" size="32" /></span><span class="farmer-kyc-document__label">{{ $label }}</span><span class="farmer-kyc-document__hint">{{ $nrcAvailable ? 'Separate page unavailable' : 'Document unavailable' }}</span></div>
                @endif
            @endforeach
            @if ($photoAvailable)
                @php $photoUrl = route('admin.farmers.document', [$farmer, $submission, 'photo']); @endphp
                <button type="button" class="farmer-kyc-document" data-dialog-open="farmer-kyc-preview" data-kyc-preview-url="{{ $photoUrl }}" data-kyc-preview-type="image" data-kyc-preview-title="{{ __('Farm Photo') }}" aria-label="{{ __('Preview Farm Photo') }}">
                    <span class="farmer-kyc-document__media"><img src="{{ $photoUrl }}" alt="{{ __('Submitted farm photo') }}" loading="lazy"></span>
                    <span class="farmer-kyc-document__label">{{ __('Farm Photo') }} <x-admin.icon name="search" size="16" /></span>
                    <span class="farmer-kyc-document__hint">{{ __('Uploaded image') }}</span>
                </button>
            @else
                <div class="farmer-kyc-document farmer-kyc-document--missing"><span class="farmer-kyc-document__media"><x-admin.icon name="product" size="32" /></span><span class="farmer-kyc-document__label">{{ __('Farm Photo') }}</span><span class="farmer-kyc-document__hint">{{ $submission?->farm_photo_path ? 'Document unavailable' : 'Not uploaded' }}</span></div>
            @endif
        </div>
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
<x-modal id="farmer-kyc-preview" title="{{ __('Document Preview') }}" size="kyc-preview">
    <div class="farmer-kyc-preview__toolbar"><span>{{ __('Zoom') }}</span><button type="button" data-kyc-zoom="out" aria-label="{{ __('Zoom out') }}">−</button><output data-kyc-zoom-value>100%</output><button type="button" data-kyc-zoom="in" aria-label="{{ __('Zoom in') }}">+</button><a data-kyc-open-original href="#" target="_blank" rel="noopener noreferrer">{{ __('Open original') }}</a></div>
    <div class="farmer-kyc-preview__viewport"><iframe title="{{ __('Full-size NRC page') }}" data-kyc-full-pdf hidden></iframe><img alt="{{ __('Full-size farm photo') }}" data-kyc-full-image hidden></div>
</x-modal>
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
