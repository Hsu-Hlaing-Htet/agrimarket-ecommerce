@props(['submission', 'nrcAvailable' => false, 'photoAvailable' => false, 'nrcPageCount' => null, 'nrcUrl' => null, 'photoUrl' => null])

<div class="farmer-kyc-documents">
    @foreach (['NRC Front' => 1, 'NRC Back' => 2] as $label => $page)
        @if ($nrcAvailable && $nrcUrl && ($page === 1 || $nrcPageCount >= 2))
            <button type="button" class="farmer-kyc-document" data-dialog-open="farmer-kyc-preview" data-kyc-preview-url="{{ $nrcUrl }}" data-kyc-preview-type="pdf" data-kyc-preview-page="{{ $page }}" data-kyc-preview-title="{{ __($label) }}" aria-label="{{ __('Preview :document', ['document' => __($label)]) }}">
                <span class="farmer-kyc-document__media"><iframe src="{{ $nrcUrl }}#page={{ $page }}&toolbar=0&navpanes=0" title="{{ __('Preview :document', ['document' => __($label)]) }}" loading="lazy" tabindex="-1" aria-hidden="true"></iframe></span>
                <span class="farmer-kyc-document__label">{{ __($label) }} <x-admin.icon name="search" size="16" /></span>
                <span class="farmer-kyc-document__hint">{{ __('NRC PDF') }} · {{ __('Page :number', ['number' => $page]) }}</span>
            </button>
        @else
            <div class="farmer-kyc-document farmer-kyc-document--missing"><span class="farmer-kyc-document__media"><x-admin.icon name="folder" size="32" /></span><span class="farmer-kyc-document__label">{{ __($label) }}</span><span class="farmer-kyc-document__hint">{{ __($nrcAvailable ? 'Separate page unavailable' : 'Document unavailable') }}</span></div>
        @endif
    @endforeach
    @if ($photoAvailable && $photoUrl)
        <button type="button" class="farmer-kyc-document" data-dialog-open="farmer-kyc-preview" data-kyc-preview-url="{{ $photoUrl }}" data-kyc-preview-type="image" data-kyc-preview-title="{{ __('Farm Photo') }}" aria-label="{{ __('Preview Farm Photo') }}">
            <span class="farmer-kyc-document__media"><img src="{{ $photoUrl }}" alt="{{ __('Submitted farm photo') }}" loading="lazy"></span>
            <span class="farmer-kyc-document__label">{{ __('Farm Photo') }} <x-admin.icon name="search" size="16" /></span>
            <span class="farmer-kyc-document__hint">{{ __('Uploaded image') }}</span>
        </button>
    @else
        <div class="farmer-kyc-document farmer-kyc-document--missing"><span class="farmer-kyc-document__media"><x-admin.icon name="product" size="32" /></span><span class="farmer-kyc-document__label">{{ __('Farm Photo') }}</span><span class="farmer-kyc-document__hint">{{ __($submission?->farm_photo_path ? 'Document unavailable' : 'Not uploaded') }}</span></div>
    @endif
</div>
