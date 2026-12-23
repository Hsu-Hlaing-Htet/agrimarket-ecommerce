@props(['id', 'name' => 'date_of_birth', 'label' => 'Date of Birth', 'value' => '', 'maxDate' => null, 'required' => false])

@php
    $selected = is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) ? $value : '';
    $error = $errors->first($name);
@endphp

<div class="form-field date-wheel" data-date-wheel data-max-date="{{ $maxDate ?? now()->toDateString() }}" data-required="{{ $required ? 'true' : 'false' }}">
    <label for="{{ $id }}-trigger">{{ __($label) }} @if ($required)<span class="required-mark">*</span>@endif</label>
    <button id="{{ $id }}-trigger" class="date-wheel__trigger" type="button" data-date-wheel-trigger aria-haspopup="dialog" aria-expanded="false" aria-controls="{{ $id }}-picker" @if ($required) aria-required="true" @endif @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif>
        <x-admin.icon name="calendar" size="18" />
        <span data-date-wheel-display>{{ $selected ? substr($selected, 8, 2).'/'.substr($selected, 5, 2).'/'.substr($selected, 0, 4) : 'DD/MM/YYYY' }}</span>
    </button>
    <input id="{{ $id }}" name="{{ $name }}" type="hidden" value="{{ $selected }}" data-date-wheel-input>
    <div id="{{ $id }}-picker" class="date-wheel__popup" role="dialog" aria-label="{{ __('Choose :date', ['date' => __($label)]) }}" hidden data-date-wheel-popup>
        <div class="date-wheel__wheels">
            <div class="date-wheel__column"><span>{{ __('Day') }}</span><div class="date-wheel__scroller" role="listbox" tabindex="0" aria-label="{{ __('Day') }}" data-date-wheel-column="day"></div></div>
            <div class="date-wheel__column"><span>{{ __('Month') }}</span><div class="date-wheel__scroller" role="listbox" tabindex="0" aria-label="{{ __('Month') }}" data-date-wheel-column="month"></div></div>
            <div class="date-wheel__column"><span>{{ __('Year') }}</span><div class="date-wheel__scroller" role="listbox" tabindex="0" aria-label="{{ __('Year') }}" data-date-wheel-column="year"></div></div>
        </div>
        <div class="date-wheel__actions"><button class="button button--quiet" type="button" data-date-wheel-cancel>{{ __('Cancel') }}</button><button class="button button--primary" type="button" data-date-wheel-confirm>{{ __('Confirm') }}</button></div>
    </div>
    @if ($error)<span id="{{ $id }}-error" class="field-error" data-server-field-error role="alert">{{ $error }}</span>@endif
</div>
