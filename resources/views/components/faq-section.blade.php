@props([
    'id' => 'marketplace-faq',
    'title' => 'Frequently Asked Questions',
    'description' => 'Helpful answers about shopping, selling, payments, and delivery on AgriMarket.',
    'eyebrow' => 'Here to help',
    'headingLevel' => 2,
    'categories' => null,
])
@php
    $categories ??= require resource_path('data/faqs.php');
@endphp
<section {{ $attributes->class(['landing-section', 'faq-tabs']) }} aria-labelledby="{{ $id }}-title" data-faq-section>
    <header class="faq-tabs__heading">
        @if($eyebrow)<p class="eyebrow">{{ __($eyebrow) }}</p>@endif
        @if($headingLevel === 1)<h1 id="{{ $id }}-title">{{ __($title) }}</h1>@else<h2 id="{{ $id }}-title">{{ __($title) }}</h2>@endif
        <p>{{ __($description) }}</p>
    </header>
    <div class="faq-tabs__tabs" role="tablist" aria-label="{{ __('FAQ categories') }}" data-faq-tabs hidden>
        @foreach($categories as $key => $category)
            <button id="{{ $id }}-tab-{{ $key }}" type="button" role="tab" aria-controls="{{ $id }}-panel-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}" data-faq-tab="{{ $key }}"><span>{{ __($category['label']) }}</span></button>
        @endforeach
    </div>
    <div class="faq-tabs__panels">
        @foreach($categories as $key => $category)
            <div id="{{ $id }}-panel-{{ $key }}" class="faq-tabs__panel" data-faq-panel="{{ $key }}">
                <h3 class="faq-tabs__category">{{ __($category['label']) }}</h3>
                @foreach($category['questions'] as $question)
                    <details class="faq-tabs__item" name="{{ $id }}-questions" data-faq-item>
                        <summary id="{{ $id }}-question-{{ $key }}-{{ $loop->index }}" aria-controls="{{ $id }}-answer-{{ $key }}-{{ $loop->index }}" data-faq-question>
                            <span>{{ __($question['question']) }}</span><span class="faq-tabs__plus" aria-hidden="true"></span>
                        </summary>
                        <div id="{{ $id }}-answer-{{ $key }}-{{ $loop->index }}" class="faq-tabs__answer" role="region" aria-labelledby="{{ $id }}-question-{{ $key }}-{{ $loop->index }}"><p>{{ __($question['answer']) }}</p></div>
                    </details>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
