@props([
    'id',
    'name',
    'label',
    'value' => '',
    'maxDate' => null,
    'minDate' => null,
    'minField' => null,
    'maxField' => null,
    'hint' => 'Choose a date of birth. Future dates are not available.',
    'required' => false,
])

@php
    $initialValue = is_string($value) ? $value : '';
    $errorMessage = $errors->first($name);
    $hintId = $id.'-hint';
    $errorId = $id.'-error';
@endphp

<div
    class="form-field admin-dropdown-select"
    data-align="left"
    data-chrono-select
    data-initial-date="{{ $initialValue }}"
    data-max-date="{{ $maxDate }}"
    data-min-date="{{ $minDate }}"
    data-min-field="{{ $minField }}"
    data-max-field="{{ $maxField }}"
    data-required="{{ $required ? 'true' : 'false' }}"
>
    <label for="{{ $id }}-trigger">
        {{ __($label) }}
        @if ($required)<span class="required-mark">*</span>@endif
    </label>
    <button
        id="{{ $id }}-trigger"
        class="admin-dropdown-select__trigger w-full"
        type="button"
        aria-haspopup="dialog"
        aria-expanded="false"
        aria-controls="{{ $id }}-calendar"
        aria-describedby="{{ $hintId }}@if ($errorMessage) {{ $errorId }}@endif"
        @if ($required) aria-required="true" @endif
        @if ($errorMessage) aria-invalid="true" @endif
        data-chrono-trigger
    >
        <span data-chrono-value>{{ preg_match('/^\d{4}-\d{2}-\d{2}$/D', $initialValue) ? substr($initialValue, 8, 2).'/'.substr($initialValue, 5, 2).'/'.substr($initialValue, 2, 2) : 'DD/MM/YY' }}</span>
        <x-admin.icon name="chevron-down" size="16" />
    </button>
    <input
        id="{{ $id }}"
        type="hidden"
        name="{{ $name }}"
        value="{{ $initialValue }}"
        data-chrono-input
    >
    <div
        id="{{ $id }}-calendar"
        class="admin-dropdown-select__panel chrono-select__calendar"
        role="dialog"
        aria-label="{{ __('Choose :date', ['date' => __($label)]) }}"
        aria-hidden="true"
        data-state="closed"
        data-placement="bottom"
        hidden
        data-chrono-calendar
    >
        <div class="chrono-select__calendar-header">
            <button type="button" class="admin-dropdown-select__trigger" aria-label="{{ __('Previous month') }}" data-chrono-month-change="-1">
                <x-admin.icon name="chevron-left" size="16" />
            </button>
            <div class="chrono-select__calendar-navigation">
                <x-admin.dropdown-select
                    :id="$id.'-month'"
                    label="Month"
                    :options="[]"
                    placeholder="{{ __('Month') }}"
                    align="left"
                    trigger-class="chrono-select__navigation-trigger"
                    portal
                    data-chrono-month
                />
                <x-admin.dropdown-select
                    :id="$id.'-year'"
                    label="Year"
                    :options="[]"
                    placeholder="{{ __('Year') }}"
                    align="left"
                    trigger-class="chrono-select__navigation-trigger chrono-select__navigation-trigger--year"
                    portal
                    data-chrono-year
                />
            </div>
            <button type="button" class="admin-dropdown-select__trigger" aria-label="{{ __('Next month') }}" data-chrono-month-change="1">
                <x-admin.icon name="chevron-right" size="16" />
            </button>
        </div>
        <h3 class="sr-only" aria-live="polite" data-chrono-heading></h3>
        <div class="chrono-select__weekdays" role="row" data-chrono-weekdays></div>
        <div class="chrono-select__days" role="grid" aria-label="{{ __('Calendar dates') }}" data-chrono-grid></div>
    </div>
    <span class="sr-only" id="{{ $hintId }}">{{ __($hint) }}</span>
    @if ($errorMessage)
        <span class="field-error" id="{{ $errorId }}">{{ $errorMessage }}</span>
    @endif
</div>
