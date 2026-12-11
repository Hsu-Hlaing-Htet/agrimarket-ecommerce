@php
    $modalContext = $modalContext ?? null;
    $idPrefix = $idPrefix ?? null;
    $useOldInput = $modalContext === null || old('delivery_agent_modal_context') === $modalContext;
    $fieldId = fn (string $field): string => $idPrefix ? $idPrefix.'-'.$field : $field;
@endphp

<x-form-errors :show="$useOldInput" :icon="true" />

<form
    method="POST"
    action="{{ $agent->exists ? route('admin.delivery-agents.update', $agent) : route('admin.delivery-agents.store') }}"
    class="form-stack"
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

    <div class="form-field">
        <label for="{{ $fieldId('password') }}">
            {{ $agent->exists ? 'New password' : 'Password' }}
            @if (! $agent->exists)<span class="required-mark">*</span>@else<span class="field-hint">Optional</span>@endif
        </label>
        <input
            id="{{ $fieldId('password') }}"
            name="password"
            type="password"
            autocomplete="new-password"
            @required(! $agent->exists)
            @if ($useOldInput && $errors->has('password')) aria-invalid="true" aria-describedby="{{ $fieldId('password') }}-error" @endif
        >
        <span class="field-hint">Use at least 12 characters with letters and numbers.</span>
        @if ($useOldInput && $errors->has('password'))
            <span class="field-error" id="{{ $fieldId('password') }}-error">{{ $errors->first('password') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="{{ $fieldId('password_confirmation') }}">Confirm password @if (! $agent->exists)<span class="required-mark">*</span>@endif</label>
        <input
            id="{{ $fieldId('password_confirmation') }}"
            name="password_confirmation"
            type="password"
            autocomplete="new-password"
            @required(! $agent->exists)
        >
    </div>

    <div class="form-actions">
        <x-button type="submit" data-modal-submit data-modal-loading-text="Saving...">
            <span data-modal-submit-label>{{ $agent->exists ? 'Save changes' : 'Create account' }}</span>
        </x-button>
        <x-button type="button" variant="quiet" data-dialog-close>Cancel</x-button>
    </div>
</form>
