@props(['value' => null])

<div class="form-field gender-field">
    <label for="gender">{{ __('Gender') }} <span class="field-hint">{{ __('Optional') }}</span></label>
    <x-admin.dropdown-select
        id="gender"
        name="gender"
        label="Gender"
        :value="$value ?? ''"
        :options="[
            ['value' => '', 'label' => 'Select gender'],
            ['value' => 'MALE', 'label' => 'Male'],
            ['value' => 'FEMALE', 'label' => 'Female'],
            ['value' => 'OTHER', 'label' => 'Other'],
        ]"
        align="left"
        trigger-class="w-full"
        :invalid="$errors->has('gender')"
        :described-by="$errors->has('gender') ? 'gender-error' : null"
    />
    <x-forms.field-error name="gender" id="gender-error" />
</div>
