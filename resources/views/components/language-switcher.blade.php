@php($locale = app()->getLocale())
<details class="language-switcher" data-language-switcher>
    <summary aria-label="{{ __('Language') }}: {{ $locale === 'my' ? 'မြန်မာ' : 'English' }}" title="{{ __('Language') }}">
        <x-admin.icon name="globe" size="19" />
        <span class="language-switcher__current">{{ $locale === 'my' ? 'မြန်မာ' : 'EN' }}</span>
        <x-admin.icon name="chevron-down" size="14" />
    </summary>
    <div class="language-switcher__menu" role="group" aria-label="{{ __('Choose language') }}">
        @foreach (['en' => 'English', 'my' => 'မြန်မာ'] as $code => $label)
            <form method="POST" action="{{ route('locale.update') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $code }}">
                <button type="submit" lang="{{ $code }}" @if($locale === $code) aria-current="true" @endif>
                    <span>{{ $label }}</span>
                    @if($locale === $code)<x-admin.icon name="check" size="16" />@endif
                </button>
            </form>
        @endforeach
    </div>
</details>
