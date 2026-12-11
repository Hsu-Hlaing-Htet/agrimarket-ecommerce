@props([
    'id',
    'label',
    'options',
    'value' => '',
    'name' => null,
    'disabled' => false,
    'align' => 'right',
    'title' => null,
])

@php($selectedValue = (string) $value)
@php($selectedLabel = 'Select an option')
@foreach ($options as $option)
    @if ((string) $option['value'] === $selectedValue)
        @php($selectedLabel = $option['label'])
    @endif
@endforeach

<div class="admin-dropdown-select" data-admin-dropdown-select data-align="{{ $align }}">
    @if ($name && ! $disabled)
        <input id="{{ $id }}-value" type="hidden" name="{{ $name }}" value="{{ $selectedValue }}" data-dropdown-value>
    @endif

    <button
        class="admin-dropdown-select__trigger"
        id="{{ $id }}"
        type="button"
        aria-label="{{ $label }}: {{ $selectedLabel }}"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="{{ $id }}-listbox"
        data-dropdown-trigger
        data-dropdown-label="{{ $label }}"
        @if ($title) title="{{ $title }}" @endif
        @disabled($disabled)
    >
        <span data-dropdown-selected>{{ $selectedLabel }}</span>
        <x-admin.icon name="chevron-down" size="16" />
    </button>

    <div
        class="admin-dropdown-select__panel"
        id="{{ $id }}-listbox"
        role="listbox"
        aria-label="{{ $label }}"
        data-dropdown-panel
        data-state="closed"
        data-placement="bottom"
        hidden
    >
        @foreach ($options as $option)
            @php($selected = (string) $option['value'] === $selectedValue)
            <div
                class="admin-dropdown-select__option"
                role="option"
                aria-selected="{{ $selected ? 'true' : 'false' }}"
                tabindex="-1"
                data-dropdown-option
                data-value="{{ $option['value'] }}"
            >
                <span>{{ $option['label'] }}</span>
                <x-admin.icon name="check" size="15" />
            </div>
        @endforeach
    </div>
</div>
