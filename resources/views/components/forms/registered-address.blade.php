@props(['region' => '', 'township' => '', 'address' => '', 'requiredRegion' => true])
@php
    $locations = \App\Support\FarmerRegistration::locations();
    $regionOptions = collect($locations)->map(fn ($location, $code) => ['value' => $code, 'label' => $location['name']])->values()->all();
    $townshipOptions = collect($locations[$region]['townships'] ?? [])->map(fn ($name) => ['value' => $name, 'label' => $name])->values()->all();
    if ($township && ((! $region) || ($region === 'MMR013' && in_array($township, ['Kamayut', 'Shwe Pyi Thar'], true)))) $townshipOptions[] = ['value' => $township, 'label' => $township];
@endphp

<div {{ $attributes->class(['form-grid', 'registered-address'])->merge(['data-registered-address' => '']) }}>
    <script type="application/json" data-registered-locations>@json($locations)</script>
    <div class="form-field">
        <label for="state_region">State / Region @if($requiredRegion)<span class="required-mark">*</span>@endif</label>
        <x-admin.dropdown-select id="state_region" name="state_region" label="State / Region" placeholder="{{ __('Select State / Region') }}" :value="$region" :options="$regionOptions" :required="$requiredRegion" :invalid="$errors->has('state_region')" :described-by="$errors->has('state_region') ? 'state_region-error' : null" trigger-class="w-full" data-location-region />
        <x-forms.field-error name="state_region" id="state_region-error" />
    </div>
    <div class="form-field">
        <label for="township">{{ __('Township') }} <span class="required-mark">*</span></label>
        <x-admin.dropdown-select id="township" name="township" label="Township" placeholder="{{ __('Select Township') }}" :value="$township" :options="$townshipOptions" :required="true" :invalid="$errors->has('township')" :described-by="$errors->has('township') ? 'township-error' : null" trigger-class="w-full" data-location-township />
        <x-forms.field-error name="township" id="township-error" />
    </div>
    <div class="form-field registered-address__detail">
        <label for="address">{{ __('Detailed Address') }} <span class="required-mark">*</span></label>
        <textarea id="address" name="address" rows="3" autocomplete="street-address" maxlength="2000" required @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ $address }}</textarea>
        <x-forms.field-error name="address" id="address-error" />
    </div>
</div>
