<section class="landing-hero" aria-labelledby="home-title" data-harvest-hero>
    <div class="landing-hero__content">
        <h1 id="home-title"><span>{{ __('Fresh & Local') }}</span><span>{{ __('Farm Products') }}</span><span>{{ __('for Everyone.') }}</span></h1>
        <p class="landing-hero__description">{{ __('Discover locally grown crops, connect directly with farmers, and support local agriculture.') }}</p>
        <div class="landing-hero__actions">
            <x-button :href="route('marketplace')">{{ __('Shop Now') }}<x-admin.icon name="arrow-right" size="18" /></x-button>
            <x-button variant="quiet" :href="route('register', ['role' => 'FARMER'])">{{ __('Become a Farmer') }}</x-button>
        </div>
    </div>

    <figure class="harvest-composition" role="img" aria-label="{{ __('Fresh mangoes, tomatoes, corn, onions, cabbage, carrots and peppers floating above a wooden harvest crate') }}">
        <img class="harvest-composition__crate" src="{{ asset('images/hero/harvest-crate.webp') }}" alt="" width="1536" height="1024" fetchpriority="high" decoding="async">
        @foreach(['mango', 'tomato', 'corn', 'onion', 'cabbage', 'carrots', 'pepper'] as $crop)
            <span class="harvest-composition__crop harvest-composition__crop--{{ $crop }}"><img src="{{ asset('images/hero/'.$crop.'.webp') }}" alt="" width="1024" height="1024" decoding="async" draggable="false"></span>
        @endforeach
    </figure>

    <ul class="landing-hero__benefits" aria-label="{{ __('AgriMarket benefits') }}">
        @foreach([
            ['sprout', 'Locally Grown', 'Discover crops from local farming communities.'],
            ['shield-check', 'Verified Farmers', 'Shop directly from approved farmers.'],
            ['handshake', 'Support Local', 'Support the people behind every harvest.'],
        ] as [$icon, $title, $description])
            <li><span class="landing-hero__benefit-icon"><x-admin.icon :name="$icon" size="21" /></span><div><h2>{{ __($title) }}</h2><p>{{ __($description) }}</p></div></li>
        @endforeach
    </ul>
</section>
