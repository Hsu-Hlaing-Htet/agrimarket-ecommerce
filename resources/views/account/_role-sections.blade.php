@if ($user->hasRole('FARMER'))
    @php($farm = $user->farmerProfile)
    @php($submission = $user->latestKycSubmission)
    <section class="customer-profile__section" aria-labelledby="farm-information-{{ $sectionId }}">
        <h2 id="farm-information-{{ $sectionId }}" class="admin-section-heading">Farm Information</h2>
        <dl class="account-details">
            <div><dt>Farm Name</dt><dd>{{ $farm?->farm_name ?? '—' }}</dd></div>
            <div><dt>Farm Type</dt><dd>{{ $farm?->farm_type ?? '—' }}</dd></div>
            <div><dt>State / Region</dt><dd>{{ $farm?->state_region ?? '—' }}</dd></div>
            <div><dt>Township</dt><dd>{{ $farm?->township ?? '—' }}</dd></div>
            <div><dt>Farm Size</dt><dd>{{ $farm?->farm_size_acres ? rtrim(rtrim((string) $farm->farm_size_acres, '0'), '.').' acres' : '—' }}</dd></div>
            <div><dt>Village / Ward</dt><dd>{{ $farm?->village_ward ?? '—' }}</dd></div>
            <div><dt>Ownership Type</dt><dd>{{ $farm?->ownership_type ?? '—' }}</dd></div>
            <div><dt>Main Agricultural Products</dt><dd>{{ $farm?->main_products ? implode(', ', $farm->main_products) : '—' }}</dd></div>
            <div class="account-details__wide"><dt>Farm Address</dt><dd>{{ $farm?->farm_address ?? '—' }}</dd></div>
            <div class="account-details__wide"><dt>Farm Description</dt><dd>{{ $farm?->description ?? '—' }}</dd></div>
        </dl>
    </section>
    <section class="customer-profile__section" aria-labelledby="kyc-information-{{ $sectionId }}">
        <h2 id="kyc-information-{{ $sectionId }}" class="admin-section-heading">KYC Verification</h2>
        <dl class="account-details">
            <div><dt>Verification Status</dt><dd>{{ $submission?->status ?? 'Not submitted' }}</dd></div>
            <div><dt>Submitted At</dt><dd>{{ $submission?->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '—' }}</dd></div>
            <div><dt>Reviewed At</dt><dd>{{ $submission?->reviewed_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '—' }}</dd></div>
            <div><dt>Selling Access</dt><dd>{{ $user->canSell() ? 'Enabled' : 'Unavailable' }}</dd></div>
            @if ($submission?->rejection_reason)<div class="account-details__wide"><dt>Rejection Reason</dt><dd>{{ $submission->rejection_reason }}</dd></div>@endif
            @if ($submission)<div><dt>NRC Document</dt><dd><a href="{{ route('account.kyc-document', [$submission, 'nrc']) }}" target="_blank" rel="noopener noreferrer">View private PDF</a></dd></div>@endif
            @if ($submission?->farm_photo_path)<div><dt>Farm Photo</dt><dd><a href="{{ route('account.kyc-document', [$submission, 'photo']) }}" target="_blank" rel="noopener noreferrer">View private photo</a></dd></div>@endif
        </dl>
        <a class="customer-profile__section-link" href="{{ route('farmer.application.edit') }}">View KYC application</a>
    </section>
@elseif ($user->hasRole('DELIVERY_AGENT'))
    <section class="customer-profile__section" aria-labelledby="delivery-information-{{ $sectionId }}">
        <h2 id="delivery-information-{{ $sectionId }}" class="admin-section-heading">Delivery Agent Information</h2>
        <dl class="account-details">
            <div><dt>Date of Birth</dt><dd>{{ $user->date_of_birth?->format('d/m/y') ?? '—' }}</dd></div>
            <div><dt>NRC</dt><dd>{{ $user->nrc ?: '—' }}</dd></div>
            <div><dt>Account Status</dt><dd>{{ $user->account_status === 'SUSPENDED' ? 'Deactivated' : ucfirst(strtolower($user->account_status)) }}</dd></div>
            <div><dt>Online Status</dt><dd>{{ $user->is_online === null ? '—' : ($user->is_online ? 'Online' : 'Offline') }}</dd></div>
        </dl>
    </section>
@endif
