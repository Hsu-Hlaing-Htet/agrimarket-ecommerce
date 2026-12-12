@props([
    'id',
    'label',
    'options',
    'value' => '',
    'name' => null,
    'disabled' => false,
    'align' => 'right',
    'title' => null,
    'placeholder' => 'Select an option',
    'required' => false,
    'invalid' => false,
    'describedBy' => null,
    'triggerClass' => '',
    'portal' => false,
    'disableEmpty' => false,
])

@php($selectedValue = (string) $value)
@php($selectedLabel = $placeholder)
@php($triggerDescription = trim(($describedBy ?? '').($required ? ' '.$id.'-dropdown-error' : '')))
@foreach ($options as $option)
    @if ((string) $option['value'] === $selectedValue)
        @php($selectedLabel = $option['label'])
    @endif
@endforeach

<div
    {{ $attributes->class(['admin-dropdown-select'])->merge([
        'data-admin-dropdown-select' => '',
        'data-align' => $align,
        'data-dropdown-portal' => $portal ? 'true' : 'false',
        'data-dropdown-disable-empty' => $disableEmpty ? 'true' : 'false',
    ]) }}
>
    <input
        id="{{ $id }}-value"
        type="hidden"
        @if ($name && ! $disabled) name="{{ $name }}" @endif
        value="{{ $selectedValue }}"
        data-dropdown-value
    >

    <button
        class="admin-dropdown-select__trigger {{ $triggerClass }}"
        id="{{ $id }}"
        type="button"
        aria-label="{{ $label }}: {{ $selectedLabel }}"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="{{ $id }}-listbox"
        @if ($required) aria-required="true" @endif
        @if ($invalid) aria-invalid="true" @endif
        @if ($invalid) data-server-invalid="true" @endif
        @if ($triggerDescription !== '') aria-describedby="{{ $triggerDescription }}" @endif
        data-dropdown-trigger
        data-dropdown-label="{{ $label }}"
        data-dropdown-placeholder="{{ $placeholder }}"
        @if ($title) title="{{ $title }}" @endif
        @disabled($disabled)
    >
        <span data-dropdown-selected>{{ $selectedLabel }}</span>
        <x-admin.icon name="chevron-down" size="16" />
    </button>

    <template data-dropdown-option-template>
        <div class="admin-dropdown-select__option" role="option" aria-selected="false" tabindex="-1" data-dropdown-option>
            <span></span>
            <x-admin.icon name="check" size="15" />
        </div>
    </template>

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
    @if ($required)
        <span class="field-error" id="{{ $id }}-dropdown-error" hidden data-dropdown-error>
            Choose {{ strtolower($label) }}.
        </span>
    @endif
</div>
