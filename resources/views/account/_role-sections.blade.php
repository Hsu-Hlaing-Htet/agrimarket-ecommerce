@if ($user->hasRole('FARMER'))
    @php($farm = $user->farmerProfile)
    @php($submission = $user->latestKycSubmission)
    <section class="customer-profile__section" aria-labelledby="farm-information-{{ $sectionId }}">
        <h2 id="farm-information-{{ $sectionId }}" class="admin-section-heading">{{ __('Farm Information') }}</h2>
        <dl class="account-details">
            <div><dt>{{ __('Farm Name') }}</dt><dd>{{ $farm?->farm_name ?? '—' }}</dd></div>
            <div><dt>{{ __('Farm Type') }}</dt><dd>{{ $farm?->farm_type ?? '—' }}</dd></div>
            <div><dt>{{ __('Farm Size') }}</dt><dd>{{ $farm?->farm_size_acres ? rtrim(rtrim((string) $farm->farm_size_acres, '0'), '.').' acres' : '—' }}</dd></div>
            <div><dt>{{ __('Ownership Type') }}</dt><dd>{{ $farm?->ownership_type ?? '—' }}</dd></div>
            <div><dt>{{ __('Main Agricultural Products') }}</dt><dd>{{ $farm?->main_products ? implode(', ', $farm->main_products) : '—' }}</dd></div>
            <div class="account-details__wide"><dt>{{ __('Farm Description') }}</dt><dd>{{ $farm?->description ?? '—' }}</dd></div>
        </dl>
    </section>
    <section class="customer-profile__section" aria-labelledby="kyc-information-{{ $sectionId }}">
        <h2 id="kyc-information-{{ $sectionId }}" class="admin-section-heading">{{ __('KYC Verification') }}</h2>
        <dl class="account-details">
            <div><dt>{{ __('Verification Status') }}</dt><dd>{{ __($submission ? ucfirst(strtolower($submission->status)) : 'Not submitted') }}</dd></div>
            <div><dt>{{ __('Submitted At') }}</dt><dd>{{ $submission?->created_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '—' }}</dd></div>
            <div><dt>{{ __('Reviewed At') }}</dt><dd>{{ $submission?->reviewed_at?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '—' }}</dd></div>
            <div><dt>{{ __('Selling Access') }}</dt><dd>{{ __($user->canSell() ? 'Enabled' : 'Unavailable') }}</dd></div>
            @if ($submission?->rejection_reason)<div class="account-details__wide"><dt>{{ __('Rejection Reason') }}</dt><dd>{{ $submission->rejection_reason }}</dd></div>@endif
        </dl>
        @if ($sectionId === 'view')
            <x-kyc.document-cards :submission="$submission" :nrc-available="$kycPreview['nrcAvailable'] ?? false" :photo-available="$kycPreview['photoAvailable'] ?? false" :nrc-page-count="$kycPreview['nrcPageCount'] ?? null" :nrc-url="$submission ? route('account.kyc-document', [$submission, 'nrc']) : null" :photo-url="$submission ? route('account.kyc-document', [$submission, 'photo']) : null" />
        @endif
        <a class="customer-profile__section-link" href="{{ route('farmer.application.edit') }}">{{ __('View KYC application') }}</a>
    </section>
@elseif ($user->hasRole('DELIVERY_AGENT'))
    <section class="customer-profile__section" aria-labelledby="delivery-information-{{ $sectionId }}">
        <h2 id="delivery-information-{{ $sectionId }}" class="admin-section-heading">{{ __('Delivery Agent Information') }}</h2>
        <dl class="account-details">
            <div><dt>{{ __('Date of Birth') }}</dt><dd>{{ $user->date_of_birth?->format('d/m/Y') ?? '—' }}</dd></div>
            <div><dt>{{ __('NRC') }}</dt><dd>{{ $user->nrc ?: '—' }}</dd></div>
            <div><dt>{{ __('Account Status') }}</dt><dd>{{ $user->account_status === 'SUSPENDED' ? 'Deactivated' : ucfirst(strtolower($user->account_status)) }}</dd></div>
            <div><dt>{{ __('Online Status') }}</dt><dd>{{ $user->is_online === null ? '—' : ($user->is_online ? 'Online' : 'Offline') }}</dd></div>
        </dl>
    </section>
@endif
