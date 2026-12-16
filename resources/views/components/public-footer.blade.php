<footer class="site-footer site-footer--public">
    <div class="site-footer__inner">
        <div class="site-footer__brand">
            <div class="site-footer__identity">
                <x-brand-logo />
                <span>AgriMarket</span>
            </div>
            <p>Connecting local farmers directly with consumers, bringing fresh agricultural products from farm to table.</p>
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
                <ul class="site-footer__socials" aria-label="AgriMarket social media">
                    @foreach($socialLinks as $platform => $social)
                        <li>
                            @if($social['url'])
                                <a class="site-footer__social" href="{{ $social['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="AgriMarket on {{ $social['label'] }} (opens in a new tab)" aria-describedby="footer-social-{{ $platform }}">
                                    <x-admin.icon :name="'brand-'.$platform" size="20" />
                                </a>
                            @else
                                <span class="site-footer__social" role="img" tabindex="0" aria-label="{{ $social['label'] }}" aria-describedby="footer-social-{{ $platform }}">
                                    <x-admin.icon :name="'brand-'.$platform" size="20" />
                                </span>
                            @endif
                            <span class="site-footer__social-tooltip" id="footer-social-{{ $platform }}" role="tooltip">{{ $social['label'] }}{{ $social['url'] ? '' : ' — local preview, URL not configured' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <nav aria-label="Footer quick links">
            <h2>Quick Links</h2>
            <ul>
                <li><a href="{{ route('home') }}">Home</a></li>
                <li><a href="{{ route('marketplace') }}">Marketplace</a></li>
                <li><a href="{{ route('home') }}#categories-title">Categories</a></li>
                <li><a href="{{ route('about') }}">About Us</a></li>
            </ul>
        </nav>

        <nav aria-label="Footer customer support">
            <h2>Customer Support</h2>
            <ul>
                <li><a href="{{ route('contact') }}">Contact Us</a></li>
                <li><a href="{{ route('faq') }}">Frequently Asked Questions</a></li>
                <li><a href="{{ route('how-it-works') }}">How It Works</a></li>
            </ul>
        </nav>

        <nav aria-label="Footer AgriMarket">
            <h2>AgriMarket</h2>
            <ul>
                <li><a href="{{ route('register', ['role' => 'FARMER']) }}">Become a Farmer</a></li>
                <li><a href="{{ route('terms') }}">Terms and Conditions</a></li>
                <li><a href="{{ route('privacy') }}">Privacy Policy</a></li>
            </ul>
        </nav>
    </div>

    <div class="site-footer__bottom">
        <p>© {{ now()->year }} AgriMarket. All rights reserved.</p>
        <p>Designed and Developed by <strong>Soe San Aye</strong></p>
    </div>
</footer>
