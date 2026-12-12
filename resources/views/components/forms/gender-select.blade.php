@props(['value' => null])

<div class="form-field gender-field">
    <label for="gender">Gender <span class="field-hint">Optional</span></label>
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
    />
    @error('gender') <span class="field-error">{{ $message }}</span> @enderror
</div>
