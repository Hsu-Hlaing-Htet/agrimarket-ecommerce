@props(['id' => 'steps'])
<section class="harvest-journey" aria-labelledby="{{ $id }}-title" data-harvest-journey>
    <header class="harvest-journey__heading">
        <h2 id="{{ $id }}-title">{{ __('From Farm to Your Door') }}</h2>
        <p>{{ __('Fresh local harvests, just a few simple steps away.') }}</p>
    </header>
    <div class="harvest-journey__steps">
        @foreach([
            ['desktop', '0 0 1000 96', 'M125 48 C205 0 295 0 375 48 S545 96 625 48 S795 0 875 48'],
            ['mobile', '0 0 88 576', 'M44 44 C12 90 12 144 44 188 S76 288 44 332 S12 432 44 476'],
        ] as [$layout, $viewBox, $path])
            <svg class="harvest-journey__connector harvest-journey__connector--{{ $layout }}" viewBox="{{ $viewBox }}" preserveAspectRatio="none" fill="none" aria-hidden="true" focusable="false">
                <defs><mask id="{{ $id }}-{{ $layout }}-mask" maskUnits="userSpaceOnUse" x="0" y="0" width="1000" height="1000"><path class="harvest-journey__draw" d="{{ $path }}" pathLength="100" stroke="white" stroke-width="6" /></mask></defs>
                <path d="{{ $path }}" stroke="currentColor" stroke-width="1.5" stroke-dasharray="5 7" vector-effect="non-scaling-stroke" mask="url(#{{ $id }}-{{ $layout }}-mask)" />
            </svg>
        @endforeach
        <ol class="harvest-journey__list" role="list">
            @foreach([
                ['search', 'Browse Crops', 'Discover local harvests and explore available products.'],
                ['sprout', 'Choose a Farmer', 'Select crops from the farmer you want to buy from.'],
                ['cart', 'Place Your Order', 'Complete checkout using available payment options.'],
                ['delivery', 'Receive Your Harvest', 'Follow your delivery and receive your crops.'],
            ] as [$icon, $title, $description])
                <li class="harvest-journey__step" style="--step-delay: {{ $loop->index * 160 }}ms">
                    <div class="harvest-journey__icon"><x-admin.icon :name="$icon" size="32" /><span class="harvest-journey__number" aria-hidden="true">{{ $loop->iteration }}</span></div>
                    <div class="harvest-journey__copy"><h3>{{ __($title) }}</h3><p>{{ __($description) }}</p></div>
                </li>
            @endforeach
        </ol>
    </div>
    <div class="harvest-journey__footer">
        <p>{{ __('Each checkout is for one farmer, with one order, payment and delivery.') }}</p>
        <x-button :href="route('marketplace')">{{ __('Start Shopping') }}<x-admin.icon name="arrow-right" size="18" /></x-button>
    </div>
</section>
