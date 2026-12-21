@props(['counts'])
<section class="market-community" aria-labelledby="community-title" data-community>
    <div class="market-community__layout">
        <div class="market-community__intro">
            <p class="market-community__eyebrow"><x-admin.icon name="sprout" size="18" />{{ __('OUR GROWING COMMUNITY') }}</p>
            <h2 id="community-title"><span>{{ __('Rooted in trust.') }}</span><span>{{ __('Growing') }}</span><em>{{ __('together.') }}</em></h2>
            <p>{{ __('Every farmer, every customer, and every harvest brings us closer to a more connected local marketplace.') }}</p>
            <p class="market-community__location"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>{{ __('Rooted in Myanmar') }}</p>
        </div>
        <dl class="market-community__stats">
            @foreach([['customers','users','Active Customers'],['farmers','sprout','Verified Farmers'],['products','shopping-bag','Listed Products'],['orders','package-check','Completed Orders']] as [$key,$icon,$label])
                <div class="market-community__stat" style="--stat-delay: {{ $loop->index * 120 }}ms">
                    <x-admin.icon :name="$icon" size="25" />
                    <dt>{{ __($label) }}</dt>
                    <dd><span aria-hidden="true" data-community-count="{{ $counts[$key] }}">{{ number_format($counts[$key]) }}</span><span class="sr-only">{{ number_format($counts[$key]) }}</span></dd>
                </div>
            @endforeach
        </dl>
    </div>
    <figure class="market-community__landscape"><img src="{{ asset('images/landing/community-fields.webp') }}" alt="{{ __('Illustrative lush Myanmar rice fields in natural daylight') }}" width="1536" height="512" loading="lazy" decoding="async"><figcaption>{{ __('Together, we grow a stronger local marketplace.') }}</figcaption></figure>
</section>
