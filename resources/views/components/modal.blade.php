@props(['id', 'title'])

<dialog id="{{ $id }}" {{ $attributes->class(['ui-modal']) }} aria-labelledby="{{ $id }}-title">
    <div class="ui-modal__header"><h2 id="{{ $id }}-title">{{ $title }}</h2><button type="button" class="ui-modal__close" data-dialog-close aria-label="Close dialog">×</button></div>
    <div class="ui-modal__content">{{ $slot }}</div>
</dialog>
