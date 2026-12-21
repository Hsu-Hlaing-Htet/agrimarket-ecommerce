@props([
    'id',
    'name' => 'nrc',
    'value' => '',
    'required' => true,
])

@php
    $reference = \App\Support\MyanmarNrc::referenceData();
    $initialValue = is_string($value) ? $value : '';
    $errorMessage = $errors->first($name);
    $hintId = $id.'-hint';
    $errorId = $id.'-error';
    $descriptionIds = $hintId.($errorMessage ? ' '.$errorId : '');
    $regionOptions = array_map(
        fn (array $region) => ['value' => $region['code'], 'label' => $region['code'].'/'],
        $reference['regions'],
    );
    $typeOptions = array_map(
        fn (array $type) => ['value' => $type['code'], 'label' => '('.$type['code'].')'],
        $reference['types'],
    );
@endphp

<div
    class="form-field admin-nrc-field"
    data-nrc-selector
    data-initial-value="{{ $initialValue }}"
>
    <label for="{{ $id }}-region">
        National Registration Card number
        @if ($required)<span class="required-mark">*</span>@endif
    </label>
    <div class="admin-nrc-field__parts" aria-describedby="{{ $descriptionIds }}">
        <x-admin.dropdown-select
            :id="$id.'-region'"
            label="State or region"
            :options="$regionOptions"
            placeholder="1/"
            value="1"
            :required="$required"
            :invalid="(bool) $errorMessage"
            :described-by="$descriptionIds"
            trigger-class="w-full"
            portal
            data-nrc-region
        />
        <x-admin.dropdown-select
            :id="$id.'-township'"
            label="Township"
            :options="[]"
            placeholder="—"
            :required="$required"
            :invalid="(bool) $errorMessage"
            :described-by="$descriptionIds"
            trigger-class="w-full"
            portal
            disable-empty
            data-nrc-township
        />
        <x-admin.dropdown-select
            :id="$id.'-type'"
            label="NRC type"
            :options="$typeOptions"
            placeholder="(N)"
            value="N"
            :required="$required"
            :invalid="(bool) $errorMessage"
            :described-by="$descriptionIds"
            trigger-class="w-full"
            portal
            data-nrc-type
        />
        <input
            id="{{ $id }}-number"
            type="text"
            inputmode="numeric"
            maxlength="6"
            pattern="[0-9]{6}"
            placeholder="000000"
            aria-label="{{ __('Six-digit NRC number') }}"
            aria-describedby="{{ $descriptionIds }}"
            @if ($required) required @endif
            @if ($errorMessage) aria-invalid="true" @endif
            data-nrc-number
        >
    </div>
    <input
        id="{{ $id }}"
        type="hidden"
        name="{{ $name }}"
        value="{{ $initialValue }}"
        data-nrc-value
    >
    <span class="sr-only" id="{{ $hintId }}">{{ __('Choose the numeric state code, township code and NRC type, then enter six digits. Leading zeros are preserved.') }}</span>
    @if ($errorMessage)
        <span class="field-error" id="{{ $errorId }}" data-server-field-error>{{ $errorMessage }}</span>
    @endif
</div>
