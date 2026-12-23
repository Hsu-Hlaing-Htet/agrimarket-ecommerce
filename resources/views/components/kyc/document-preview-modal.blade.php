<x-modal id="farmer-kyc-preview" title="{{ __('Document Preview') }}" size="kyc-preview">
    <div class="farmer-kyc-preview__toolbar"><span>{{ __('Zoom') }}</span><button type="button" data-kyc-zoom="out" aria-label="{{ __('Zoom out') }}">−</button><output data-kyc-zoom-value>100%</output><button type="button" data-kyc-zoom="in" aria-label="{{ __('Zoom in') }}">+</button><a data-kyc-open-original href="#" target="_blank" rel="noopener noreferrer">{{ __('Open original') }}</a></div>
    <div class="farmer-kyc-preview__viewport"><iframe title="{{ __('Full-size NRC page') }}" data-kyc-full-pdf hidden></iframe><img alt="{{ __('Full-size farm photo') }}" data-kyc-full-image hidden></div>
</x-modal>
