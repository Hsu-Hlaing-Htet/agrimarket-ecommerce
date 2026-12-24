@props([
    'id',
    'label',
    'options' => [],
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
    'searchable' => false,
    'asyncUrl' => null,
    'searchPlaceholder' => 'Search options',
    'optionAvatar' => false,
])

@php($selectedValue = (string) $value)
@php($selectedLabel = __($placeholder))
@php($optionLabel = fn ($option) => (string) ($option['value'] ?? '') === 'DELIVERY_FAILED' ? __('Failed') : ((string) ($option['value'] ?? '') === '' || preg_match('/^[A-Z_]+$/', (string) ($option['value'] ?? '')) || in_array((string) ($option['value'] ?? ''), ['visible', 'hidden', 'pending', 'approved', 'rejected', 'expired', 'active', 'inactive'], true) ? __($option['label']) : $option['label']))
@php($triggerDescription = trim(($describedBy ?? '').($required ? ' '.$id.'-dropdown-error' : '')))
@php($selectedAvatar = null)
@php($selectedInitials = '')
@foreach ($options as $option)
    @if ((string) $option['value'] === $selectedValue)
        @php($selectedLabel = $optionLabel($option))
        @php($selectedAvatar = $option['avatar_url'] ?? null)
        @php($selectedInitials = $option['initials'] ?? '')
    @endif
@endforeach

<div
    {{ $attributes->class(['admin-dropdown-select'])->merge([
        'data-admin-dropdown-select' => '',
        'data-align' => $align,
        'data-dropdown-portal' => $portal ? 'true' : 'false',
        'data-dropdown-disable-empty' => $disableEmpty ? 'true' : 'false',
        'data-dropdown-async-url' => $asyncUrl ?? '',
        'data-dropdown-searchable' => $searchable ? 'true' : 'false',
        'data-dropdown-option-avatar' => $optionAvatar ? 'true' : 'false',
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
        aria-label="{{ __($label) }}: {{ $selectedLabel }}"
        aria-haspopup="listbox"
        aria-expanded="false"
        aria-controls="{{ $searchable ? $id.'-options' : $id.'-listbox' }}"
        @if ($required) aria-required="true" @endif
        @if ($invalid) aria-invalid="true" @endif
        @if ($invalid) data-server-invalid="true" @endif
        @if ($triggerDescription !== '') aria-describedby="{{ $triggerDescription }}" @endif
        data-dropdown-trigger
        data-dropdown-label="{{ __($label) }}"
        data-dropdown-placeholder="{{ __($placeholder) }}"
        @if ($title) title="{{ __($title) }}" @endif
        @disabled($disabled)
    >
        @if ($optionAvatar)
            <span class="admin-dropdown-select__avatar" data-dropdown-trigger-avatar @if ($selectedValue === '') hidden @endif aria-hidden="true">
                <img @if ($selectedAvatar) src="{{ $selectedAvatar }}" @endif alt="" data-dropdown-trigger-image @if (! $selectedAvatar) hidden @endif>
                <span data-dropdown-trigger-initials>{{ $selectedInitials }}</span>
            </span>
        @endif
        <span data-dropdown-selected>{{ $selectedLabel }}</span>
        <x-admin.icon name="chevron-down" size="16" />
    </button>

    <template data-dropdown-option-template>
        <div class="admin-dropdown-select__option {{ $optionAvatar ? 'admin-dropdown-select__option--avatar' : '' }}" role="option" aria-selected="false" tabindex="-1" data-dropdown-option>
            @if ($optionAvatar)
                <span class="admin-dropdown-select__avatar" data-dropdown-option-avatar aria-hidden="true">
                    <img alt="" data-dropdown-option-image hidden>
                    <span data-dropdown-option-initials></span>
                </span>
            @endif
            <span data-dropdown-option-label></span>
            <x-admin.icon name="check" size="15" />
        </div>
    </template>

    <div
        class="admin-dropdown-select__panel {{ $searchable ? 'admin-dropdown-select__panel--searchable' : '' }}"
        id="{{ $id }}-listbox"
        role="{{ $searchable ? 'presentation' : 'listbox' }}"
        @if (! $searchable) aria-label="{{ __($label) }}" @endif
        data-dropdown-panel
        data-state="closed"
        data-placement="bottom"
        hidden
    >
        @if ($searchable)
            <label class="admin-dropdown-select__search" for="{{ $id }}-search"><x-admin.icon name="search" size="16" /><input id="{{ $id }}-search" type="search" placeholder="{{ __($searchPlaceholder) }}" autocomplete="off" data-dropdown-search aria-label="{{ __($searchPlaceholder) }}"></label>
            <p class="admin-dropdown-select__search-status" role="status" aria-live="polite" data-dropdown-search-status hidden></p>
            <div class="admin-dropdown-select__options" id="{{ $id }}-options" role="listbox" aria-label="{{ __($label) }}" data-dropdown-options>
        @endif
        @foreach ($options as $option)
            @php($selected = (string) $option['value'] === $selectedValue)
            <div
                class="admin-dropdown-select__option {{ $optionAvatar ? 'admin-dropdown-select__option--avatar' : '' }}"
                role="option"
                aria-selected="{{ $selected ? 'true' : 'false' }}"
                tabindex="-1"
                data-dropdown-option
                data-value="{{ $option['value'] }}"
                @if ($optionAvatar) data-avatar-url="{{ $option['avatar_url'] ?? '' }}" data-initials="{{ $option['initials'] ?? '' }}" @endif
            >
                @if ($optionAvatar)
                    <span class="admin-dropdown-select__avatar" data-dropdown-option-avatar aria-hidden="true">
                        @if ($option['avatar_url'] ?? null)<img src="{{ $option['avatar_url'] }}" alt="" data-dropdown-option-image>@else<img alt="" data-dropdown-option-image hidden>@endif
                        <span data-dropdown-option-initials>{{ $option['initials'] ?? '' }}</span>
                    </span>
                @endif
                <span data-dropdown-option-label>{{ $optionLabel($option) }}</span>
                <x-admin.icon name="check" size="15" />
            </div>
        @endforeach
        @if ($searchable)
            </div>
        @endif
    </div>
    @if ($required)
        <span class="field-error" id="{{ $id }}-dropdown-error" hidden data-dropdown-error>
            {{ __('Choose :label.', ['label' => __($label)]) }}
        </span>
    @endif
</div>
