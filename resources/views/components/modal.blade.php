@props(['id', 'title', 'description' => null, 'size' => 'standard', 'openOnLoad' => false])

<dialog
    id="{{ $id }}"
    {{ $attributes->class(['ui-modal', 'ui-modal--'.$size]) }}
    aria-labelledby="{{ $id }}-title"
    @if ($description) aria-describedby="{{ $id }}-description" @endif
    aria-modal="true"
    data-ui-modal
    data-close-on-backdrop
    @if ($openOnLoad) data-dialog-open-on-load @endif
>
    <header class="ui-modal__header">
        <div class="ui-modal__heading">
            <h2 id="{{ $id }}-title">{{ __($title) }}</h2>
            @if ($description)
                <p id="{{ $id }}-description">{{ __($description) }}</p>
            @endif
        </div>
        <button type="button" class="ui-modal__close" data-dialog-close aria-label="{{ __('Close dialog') }}">
            <x-admin.icon name="plus" size="18" />
        </button>
    </header>
    <div class="ui-modal__content">{{ $slot }}</div>
</dialog>
