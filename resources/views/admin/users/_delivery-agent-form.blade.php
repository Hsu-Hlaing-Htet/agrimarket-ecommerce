@php
    $modalContext = $modalContext ?? null;
    $idPrefix = $idPrefix ?? null;
    $useOldInput = $modalContext === null || old('delivery_agent_modal_context') === $modalContext;
    $fieldId = fn (string $field): string => $idPrefix ? $idPrefix.'-'.$field : $field;
    $dateOfBirth = $agent->date_of_birth?->format('Y-m-d') ?? '';
    $initialDateOfBirth = $useOldInput ? old('date_of_birth', $dateOfBirth) : $dateOfBirth;
    $initialNrc = $useOldInput ? old('nrc', $agent->nrc) : $agent->nrc;
@endphp

<x-form-errors :show="$useOldInput" :icon="true" />

<form
    method="POST"
    action="{{ $agent->exists ? route('admin.delivery-agents.update', $agent) : route('admin.delivery-agents.store') }}"
    class="form-stack admin-user-form-grid"
    data-modal-form
>
    @csrf
    @if ($modalContext !== null)
        <input type="hidden" name="delivery_agent_modal_context" value="{{ $modalContext }}">
    @endif
    @if ($agent->exists)
        @method('PUT')
    @endif

    <div class="form-field">
        <label for="{{ $fieldId('first_name') }}">First name <span class="required-mark">*</span></label>
        <input
            id="{{ $fieldId('first_name') }}"
            name="first_name"
            type="text"
            value="{{ $useOldInput ? old('first_name', $agent->first_name) : $agent->first_name }}"
            maxlength="120"
            autocomplete="given-name"
            required
            data-dialog-initial-focus
            @if ($useOldInput && $errors->has('first_name')) aria-invalid="true" aria-describedby="{{ $fieldId('first_name') }}-error" @endif
        >
        @if ($useOldInput && $errors->has('first_name'))
            <span class="field-error" id="{{ $fieldId('first_name') }}-error">{{ $errors->first('first_name') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="{{ $fieldId('last_name') }}">Last name <span class="field-hint">Optional</span></label>
        <input
            id="{{ $fieldId('last_name') }}"
            name="last_name"
            type="text"
            value="{{ $useOldInput ? old('last_name', $agent->last_name) : $agent->last_name }}"
            maxlength="120"
            autocomplete="family-name"
            @if ($useOldInput && $errors->has('last_name')) aria-invalid="true" aria-describedby="{{ $fieldId('last_name') }}-error" @endif
        >
        @if ($useOldInput && $errors->has('last_name'))
            <span class="field-error" id="{{ $fieldId('last_name') }}-error">{{ $errors->first('last_name') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="{{ $fieldId('email') }}">Email <span class="required-mark">*</span></label>
        <input
            id="{{ $fieldId('email') }}"
            name="email"
            type="email"
            value="{{ $useOldInput ? old('email', $agent->email) : $agent->email }}"
            maxlength="254"
            autocomplete="email"
            required
            @if ($useOldInput && $errors->has('email')) aria-invalid="true" aria-describedby="{{ $fieldId('email') }}-error" @endif
        >
        @if ($useOldInput && $errors->has('email'))
            <span class="field-error" id="{{ $fieldId('email') }}-error">{{ $errors->first('email') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="{{ $fieldId('phone') }}">Phone <span class="required-mark">*</span></label>
        <input
            id="{{ $fieldId('phone') }}"
            name="phone"
            type="tel"
            value="{{ $useOldInput ? old('phone', $agent->phone) : $agent->phone }}"
            maxlength="32"
            autocomplete="tel"
            required
            @if ($useOldInput && $errors->has('phone')) aria-invalid="true" aria-describedby="{{ $fieldId('phone') }}-error" @endif
        >
        @if ($useOldInput && $errors->has('phone'))
            <span class="field-error" id="{{ $fieldId('phone') }}-error">{{ $errors->first('phone') }}</span>
        @endif
    </div>

    <x-forms.chrono-select
        :id="$fieldId('date_of_birth')"
        name="date_of_birth"
        label="Date of birth"
        :value="$initialDateOfBirth"
        :max-date="now()->toDateString()"
        :required="true"
    />

    <x-forms.nrc-selector
        :id="$fieldId('nrc')"
        :value="$initialNrc"
    />

    <div class="form-actions">
        <x-button type="submit" data-modal-submit data-modal-loading-text="Saving...">
            <span data-modal-submit-label>{{ $agent->exists ? 'Save changes' : 'Create' }}</span>
        </x-button>
        <x-button type="button" variant="quiet" data-dialog-close>Cancel</x-button>
    </div>
</form>
