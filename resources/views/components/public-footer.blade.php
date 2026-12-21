<footer class="site-footer site-footer--public">
    <div class="site-footer__inner">
        <div class="site-footer__brand">
            <div class="site-footer__identity">
                <x-brand-logo />
                <span>AgriMarket</span>
            </div>
            <p>{{ __('Connecting local farmers directly with consumers, bringing fresh agricultural products from farm to table.') }}</p>
            @php
                $socialPlatforms = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn'];
                $socialLinks = collect($socialPlatforms)->map(function ($label, $platform) {
                    $url = config('social.'.$platform);
                    $validUrl = is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
                        && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['https', 'http'], true)
                        && parse_url($url, PHP_URL_USER) === null && parse_url($url, PHP_URL_PASS) === null;
                    return ['label' => $label, 'url' => $validUrl ? $url : null];
                })->filter(fn ($social) => $social['url'] || app()->environment('local'));
            @endphp
            @if($socialLinks->isNotEmpty())
                <ul class="site-footer__socials" aria-label="{{ __('AgriMarket social media') }}">
                    @foreach($socialLinks as $platform => $social)
                        <li>
                            @if($social['url'])
                                <a class="site-footer__social" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ __('AgriMarket on :platform (opens in a new tab)', ['platform' => $social['label']]) }}" aria-describedby="footer-social-{{ $platform }}">
                                    <x-admin.icon :name="'brand-'.$platform" size="20" />
                                </a>
                            @else
                                <span class="site-footer__social" role="img" tabindex="0" aria-label="{{ $social['label'] }}" aria-describedby="footer-social-{{ $platform }}">
                                    <x-admin.icon :name="'brand-'.$platform" size="20" />
                                </span>
                            @endif
                            <span class="site-footer__social-tooltip" id="footer-social-{{ $platform }}" role="tooltip">{{ $social['label'] }}{{ $social['url'] ? '' : ' — '.__('local preview, URL not configured') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <nav aria-label="{{ __('Footer quick links') }}">
            <h2>{{ __('Quick Links') }}</h2>
            <ul>
                <li><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
                <li><a href="{{ route('marketplace') }}">{{ __('Marketplace') }}</a></li>
                <li><a href="{{ route('home') }}#categories-title">{{ __('Categories') }}</a></li>
                <li><a href="{{ route('about') }}">{{ __('About Us') }}</a></li>
            </ul>
        </nav>

        <nav aria-label="{{ __('Footer customer support') }}">
            <h2>{{ __('Customer Support') }}</h2>
            <ul>
                <li><a href="{{ route('contact') }}">{{ __('Contact Us') }}</a></li>
                <li><a href="{{ route('faq') }}">{{ __('Frequently Asked Questions') }}</a></li>
                <li><a href="{{ route('how-it-works') }}">{{ __('How It Works') }}</a></li>
            </ul>
        </nav>

        <nav aria-label="{{ __('Footer AgriMarket') }}">
            <h2>AgriMarket</h2>
            <ul>
                <li><a href="{{ route('register', ['role' => 'FARMER']) }}">{{ __('Become a Farmer') }}</a></li>
                <li><a href="{{ route('terms') }}">{{ __('Terms and Conditions') }}</a></li>
                <li><a href="{{ route('privacy') }}">{{ __('Privacy Policy') }}</a></li>
            </ul>
        </nav>
    </div>

    <div class="site-footer__bottom">
        <p>© {{ now()->year }} {{ __('AgriMarket. All rights reserved.') }}</p>
        <p>{{ __('Designed and Developed by') }} <strong>Soe San Aye</strong></p>
    </div>
</footer>
