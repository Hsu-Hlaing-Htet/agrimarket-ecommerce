<x-form-errors :icon="true" />

<form
    method="POST"
    action="{{ $agent->exists ? route('admin.delivery-agents.update', $agent) : route('admin.delivery-agents.store') }}"
    class="form-stack admin-user-form-grid"
>
    @csrf
    @if ($agent->exists)
        @method('PUT')
    @endif

    <div class="form-field">
        <label for="first_name">First name <span class="required-mark">*</span></label>
        <input
            id="first_name"
            name="first_name"
            type="text"
            value="{{ old('first_name', $agent->first_name) }}"
            maxlength="120"
            autocomplete="given-name"
            required
            @if ($errors->has('first_name')) aria-invalid="true" aria-describedby="first_name-error" @endif
        >
        @if ($errors->has('first_name'))
            <span class="field-error" id="first_name-error">{{ $errors->first('first_name') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="last_name">Last name <span class="field-hint">Optional</span></label>
        <input
            id="last_name"
            name="last_name"
            type="text"
            value="{{ old('last_name', $agent->last_name) }}"
            maxlength="120"
            autocomplete="family-name"
            @if ($errors->has('last_name')) aria-invalid="true" aria-describedby="last_name-error" @endif
        >
        @if ($errors->has('last_name'))
            <span class="field-error" id="last_name-error">{{ $errors->first('last_name') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="email">Email <span class="required-mark">*</span></label>
        <input
            id="email"
            name="email"
            type="email"
            value="{{ old('email', $agent->email) }}"
            maxlength="254"
            autocomplete="email"
            required
            @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
        >
        @if ($errors->has('email'))
            <span class="field-error" id="email-error">{{ $errors->first('email') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="phone">Phone <span class="required-mark">*</span></label>
        <input
            id="phone"
            name="phone"
            type="tel"
            value="{{ old('phone', $agent->phone) }}"
            maxlength="32"
            autocomplete="tel"
            required
            @if ($errors->has('phone')) aria-invalid="true" aria-describedby="phone-error" @endif
        >
        @if ($errors->has('phone'))
            <span class="field-error" id="phone-error">{{ $errors->first('phone') }}</span>
        @endif
    </div>

    <x-forms.gender-select :value="old('gender', $agent->gender)" />

    <x-forms.chrono-select
        id="date_of_birth"
        name="date_of_birth"
        label="Date of birth"
        :value="old('date_of_birth', $agent->date_of_birth?->format('Y-m-d'))"
        :max-date="now()->toDateString()"
        :required="true"
    />

    <x-forms.nrc-selector
        id="nrc"
        :value="old('nrc', $agent->nrc)"
    />

    <div class="form-field agent-address">
        <label for="address">Address <span class="field-hint">Optional</span></label>
        <textarea id="address" name="address" autocomplete="street-address" rows="3" maxlength="2000"
            @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ old('address', $agent->address) }}</textarea>
        @error('address') <span class="field-error" id="address-error">{{ $message }}</span> @enderror
    </div>

    <div class="form-actions">
        <x-button type="submit">
            <span>{{ $agent->exists ? 'Save changes' : 'Create' }}</span>
        </x-button>
        <x-button variant="quiet" :href="route('admin.users.index', ['role' => 'DELIVERY_AGENT', 'role_view' => 1])">Cancel</x-button>
    </div>
</form>
