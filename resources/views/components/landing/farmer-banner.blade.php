<section class="farmer-callout" aria-labelledby="farmer-callout-title" data-farmer-banner>
    <div class="farmer-callout__photo">
        <img src="{{ asset('images/landing/farmer-harvest.webp') }}" alt="{{ __('Illustrative Myanmar farmer holding freshly harvested vegetables in a sunlit field') }}" width="1536" height="1024" loading="lazy" decoding="async">
    </div>
    <div class="farmer-callout__content">
        <p class="farmer-callout__eyebrow">{{ __('GROW WITH AGRIMARKET') }}</p>
        <h2 id="farmer-callout-title"><span>{{ __('Your Harvest.') }}</span><span>{{ __('Your Opportunity.') }}</span></h2>
        <p class="farmer-callout__description">{{ __('Bring your crops to a wider marketplace, connect directly with customers, and grow your farming business.') }}</p>
        <div class="farmer-callout__action">
            <x-button :href="route('register', ['role' => 'FARMER'])">{{ __('Become a Farmer') }}<x-admin.icon name="arrow-right" size="18" /></x-button>
            <p class="farmer-callout__note">{{ __('Farmer verification required before selling.') }}</p>
        </div>
    </div>
</section>
