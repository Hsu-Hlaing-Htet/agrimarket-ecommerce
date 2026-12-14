@extends('layouts.admin', ['pageTitle' => 'Farmer Details', 'breadcrumbs' => ['Admin', 'Farmers', 'Farmer Details']])
@section('content')
@php
    $submission = $farmer->latestKycSubmission;
    $farm = $submission?->farm_snapshot ?? $farmer->farmerProfile?->toArray() ?? [];
    $locations = \App\Support\FarmerRegistration::locations();
    $actions = [];
    if ($submission?->status === 'PENDING') $actions = ['approve' => 'Approve Registration', 'reject' => 'Reject Registration'];
    $actions += $farmer->isActive() ? ['ban' => 'Ban Account'] : ['unban' => 'Unban Account'];
@endphp
<div class="admin-user-detail-page">
<x-admin.page-heading title="Farmer Details"><x-button variant="quiet" :href="route('admin.farmers.index', $list)" data-farmer-link>Back</x-button></x-admin.page-heading>
<x-form-errors />
<article class="admin-card admin-user-detail-card">
    <header class="admin-profile-heading">
        <x-portal.avatar :user="$farmer" />
        <div><h2>{{ $farmer->full_name }}</h2><p>Farmer ID: {{ $farmer->id }}</p><div class="admin-profile-heading__meta"><x-admin.status-badge :status="$farmer->account_status" /> @if ($submission)<x-admin.status-badge :status="$submission->status" />@else <span>No application submitted</span>@endif</div></div>
    </header>
    <section class="admin-user-section"><h2>Personal Information</h2><dl class="admin-user-details">
        @foreach (['first_name' => 'First Name', 'last_name' => 'Last Name', 'gender' => 'Gender', 'email' => 'Email', 'phone' => 'Phone Number', 'township' => 'Township'] as $field => $label)
            <div><dt>{{ $label }}</dt><dd>{{ $farmer->$field ?: '—' }}</dd></div>
        @endforeach
        <div><dt>Date of Birth</dt><dd>{{ $farmer->date_of_birth?->format('d/m/y') ?? '—' }}</dd></div>
        <div><dt>NRC</dt><dd>{{ $submission?->nrc_number ?? $farmer->nrc ?? '—' }}</dd></div>
        <div class="admin-user-details__wide"><dt>Address</dt><dd>{{ $farmer->address ?: '—' }}</dd></div>
    </dl></section>
    <section class="admin-user-section"><h2>Farm Information</h2><dl class="admin-user-details">
        @foreach (['farm_name' => 'Farm Name', 'farm_size_acres' => 'Farm Size (acres)', 'farm_type' => 'Farm Type', 'village_ward' => 'Village / Ward', 'ownership_type' => 'Ownership Type'] as $field => $label)
            <div><dt>{{ $label }}</dt><dd>{{ $farm[$field] ?? '—' }}</dd></div>
        @endforeach
        <div><dt>State / Region</dt><dd>{{ $locations[$farm['state_region'] ?? '']['name'] ?? '—' }}</dd></div>
        <div><dt>Township</dt><dd>{{ $locations[$farm['state_region'] ?? '']['townships'][$farm['township'] ?? ''] ?? '—' }}</dd></div>
        <div><dt>Main Agricultural Products</dt><dd>{{ implode(', ', $farm['main_products'] ?? []) ?: '—' }}</dd></div>
        <div class="admin-user-details__wide"><dt>Farm Address</dt><dd>{{ $farm['farm_address'] ?? '—' }}</dd></div>
        <div class="admin-user-details__wide"><dt>Farm Description</dt><dd>{{ $farm['description'] ?? '—' }}</dd></div>
    </dl></section>
    <section class="admin-user-section"><h2>KYC Documents</h2>
        @if ($submission)
            <a href="{{ route('admin.farmers.document', [$farmer, $submission, 'nrc']) }}" target="_blank" rel="noopener">Preview NRC front and back PDF (full size)</a>
            @if ($submission->farm_photo_path)<p><a href="{{ route('admin.farmers.document', [$farmer, $submission, 'photo']) }}" target="_blank" rel="noopener">Preview Farm Photo (full size)</a></p>@endif
        @else <p>—</p>@endif
    </section>
    <section class="admin-user-section"><h2>Registration Information</h2><dl class="admin-user-details">
        <div><dt>Registration Date</dt><dd>{{ $farmer->created_at->format('d/m/y H:i') }}</dd></div>
        <div><dt>Verification Status</dt><dd>{{ $submission?->status ?? 'Not submitted' }}</dd></div>
        <div><dt>Reviewed Date</dt><dd>{{ $submission?->reviewed_at?->format('d/m/y H:i') ?? '—' }}</dd></div>
        <div><dt>Reviewed By</dt><dd>{{ $submission?->reviewer?->full_name ?? '—' }}</dd></div>
        <div><dt>Email Verification</dt><dd>{{ $farmer->email_verified_at ? 'Verified' : 'Not verified' }}</dd></div>
        <div><dt>Selling Eligibility</dt><dd>{{ $farmer->canSell() ? 'Eligible' : 'Not eligible' }}</dd></div>
        <div><dt>Updated At</dt><dd>{{ $farmer->updated_at->format('d/m/y H:i') }}</dd></div>
        <div class="admin-user-details__wide"><dt>Rejection Reason</dt><dd>{{ $submission?->rejection_reason ?: '—' }}</dd></div>
    </dl></section>
    <section class="admin-user-section"><h2>Verification History</h2>
        @forelse ($farmer->kycSubmissions->sortByDesc('id') as $history)
        <details class="farmer-history"><summary>{{ $history->created_at->format('d/m/y H:i') }} · {{ $history->status }}</summary>
            <p>Reviewed by {{ $history->reviewer?->full_name ?? '—' }} · {{ $history->reviewed_at?->format('d/m/y H:i') ?? '—' }}</p>
            @if ($history->rejection_reason)<p>{{ $history->rejection_reason }}</p>@endif
            <p>NRC: {{ $history->nrc_number }}</p>
            @foreach (['Personal Information' => $history->personal_snapshot ?? [], 'Farm Information' => $history->farm_snapshot ?? []] as $section => $values)
            <h3>{{ $section }}</h3><dl class="admin-user-details">
            @foreach ($values as $field => $value)
                @php
                    $display = is_array($value) ? implode(', ', $value) : ($value ?: '—');
                    if ($section === 'Farm Information' && $field === 'state_region') $display = $locations[$value]['name'] ?? $value;
                    if ($section === 'Farm Information' && $field === 'township') $display = $locations[$history->farm_snapshot['state_region'] ?? '']['townships'][$value] ?? $value;
                @endphp
                <div><dt>{{ str($field)->replace('_', ' ')->title() }}</dt><dd>{{ $display }}</dd></div>
            @endforeach
            </dl>
            @endforeach
            <a href="{{ route('admin.farmers.document', [$farmer, $history, 'nrc']) }}" target="_blank" rel="noopener">Submitted NRC document</a>
            @if ($history->farm_photo_path)<a href="{{ route('admin.farmers.document', [$farmer, $history, 'photo']) }}" target="_blank" rel="noopener">Submitted Farm Photo</a>@endif
        </details>
        @empty <p>—</p>@endforelse
    </section>
    @if ($farmer->farmerAccountActions->isNotEmpty())
    <section class="admin-user-section"><h2>Account History</h2>
        @foreach ($farmer->farmerAccountActions->sortByDesc('id') as $history)
            <p>{{ $history->created_at->format('d/m/y H:i') }} · {{ $history->admin?->full_name ?? '—' }} · {{ ucfirst($history->action) }} ({{ $history->previous_status }} → {{ $history->new_status }})</p><p>{{ $history->reason ?: '—' }}</p>
        @endforeach
    </section>
    @endif
    @if ($actions)
    <section class="admin-user-section farmer-actions" aria-label="Farmer actions">
        @foreach ($actions as $action => $label)
            @if (in_array($action, ['ban', 'unban']))
                <button type="button" class="admin-table-action {{ $action === 'ban' ? 'admin-user-row-actions__deactivate' : '' }}" data-dialog-open="farmer-{{ $action }}" title="{{ $label }}" aria-label="{{ $label }}"><x-admin.icon :name="$action === 'ban' ? 'user-minus' : 'user-check'" size="18" /></button>
            @else
                <x-button type="button" variant="quiet" :data-dialog-open="'farmer-'.$action">{{ $label }}</x-button>
            @endif
        @endforeach
    </section>
    @endif
</article>
</div>
@foreach ($actions as $action => $label)
<x-modal :id="'farmer-'.$action" :title="$label" :description="$action === 'unban' ? 'Restore account access? Selling still requires approved KYC and selling permission.' : 'Confirm this action for '.$farmer->full_name.'.'">
    <form method="POST" action="{{ route('admin.farmers.update', $farmer) }}" class="form-stack" data-farmer-action>
        @csrf @method('PATCH')
        <input type="hidden" name="action" value="{{ $action }}"><input type="hidden" name="submission_id" value="{{ $submission?->id }}"><input type="hidden" name="expected_status" value="{{ $farmer->account_status }}">
        @if (in_array($action, ['reject', 'ban']))<div class="form-field"><label for="reason-{{ $action }}">Reason *</label><textarea id="reason-{{ $action }}" name="reason" required maxlength="2000"></textarea></div>@endif
        <p role="alert" data-farmer-error hidden></p>
        <div class="farmer-actions"><x-button type="submit">{{ $label }}</x-button><x-button type="button" variant="quiet" data-dialog-close>Cancel</x-button></div>
    </form>
</x-modal>
@endforeach
@endsection
