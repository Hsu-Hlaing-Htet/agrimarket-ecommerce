@php
    $farm = $farm ?? [];
    $locations = \App\Support\FarmerRegistration::locations();
    $fieldValue = function ($field) use ($farm) {
        $value = old('farm.'.$field, $farm[$field] ?? '');
        return is_scalar($value) ? $value : '';
    };
    $region = $fieldValue('state_region');
    $selectedProducts = old('farm.main_products', $farm['main_products'] ?? []);
    $selectedProducts = is_array($selectedProducts) ? $selectedProducts : [];
    $options = fn ($values) => collect($values)->map(fn ($value) => ['value' => $value, 'label' => $value])->all();
@endphp
<fieldset class="form-stack farmer-registration-fields" data-farmer-fields>
    <legend class="admin-section-heading">Farm Information</legend>
    <div class="form-grid">
        <div class="form-field"><label for="farm-name">Farm Name *</label><input id="farm-name" name="farm[farm_name]" value="{{ $fieldValue('farm_name') }}" maxlength="160" required></div>
        <div class="form-field"><label for="farm-region">State / Region *</label>
            <x-admin.dropdown-select id="farm-region" name="farm[state_region]" label="State / Region" :value="$region" :options="collect($locations)->map(fn ($value, $key) => ['value' => $key, 'label' => $value['name']])->values()->all()" :required="true" data-farm-region />
        </div>
        <div class="form-field"><label for="farm-township">Township *</label>
            <x-admin.dropdown-select id="farm-township" name="farm[township]" label="Township" :value="$fieldValue('township')" :options="collect($locations[$region]['townships'] ?? [])->map(fn ($name, $code) => ['value' => $code, 'label' => $name])->values()->all()" :required="true" data-farm-township />
        </div>
        <div class="form-field"><label for="farm-village">Village / Ward</label><input id="farm-village" name="farm[village_ward]" value="{{ $fieldValue('village_ward') }}" maxlength="160"></div>
    </div>
    <div class="form-field"><label for="farm-address">Farm Address *</label><textarea id="farm-address" name="farm[farm_address]" maxlength="2000" required>{{ $fieldValue('farm_address') }}</textarea></div>
    <div class="form-grid">
        <div class="form-field"><label for="farm-size">Farm Size (acres) *</label><input id="farm-size" name="farm[farm_size_acres]" type="number" min="0.0001" max="99999999.9999" step="0.0001" value="{{ $fieldValue('farm_size_acres') }}" required></div>
        <div class="form-field"><label for="farm-type">Farm Type *</label><x-admin.dropdown-select id="farm-type" name="farm[farm_type]" label="Farm Type" :value="$fieldValue('farm_type')" :options="$options(\App\Support\FarmerRegistration::TYPES)" :required="true" /></div>
        <div class="form-field"><label for="farm-ownership">Ownership Type</label><x-admin.dropdown-select id="farm-ownership" name="farm[ownership_type]" label="Ownership Type" :value="$fieldValue('ownership_type')" :options="array_merge([['value' => '', 'label' => 'Not specified']], $options(['Owned', 'Rented', 'Other']))" /></div>
    </div>
    <fieldset class="form-field"><legend>Main Agricultural Products *</legend>
        <div class="farmer-product-options" data-farm-products>
        @foreach (\App\Support\FarmerRegistration::PRODUCTS as $product)
            <label><input type="checkbox" name="farm[main_products][]" value="{{ $product }}" @checked(in_array($product, $selectedProducts))> {{ $product }}</label>
        @endforeach
        </div>
    </fieldset>
    <div class="form-field"><label for="farm-description">Farm Description</label><textarea id="farm-description" name="farm[description]" maxlength="5000">{{ $fieldValue('description') }}</textarea></div>
    <fieldset class="form-stack"><legend class="admin-section-heading">Verification Documents</legend>
        <div class="form-field"><label for="kyc-nrc">NRC Number *</label><input id="kyc-nrc" name="nrc_number" value="{{ is_string(old('nrc_number')) ? old('nrc_number') : '' }}" placeholder="10/ThaHtaNa(N)293178" maxlength="80" required></div>
        <div class="form-field"><label for="kyc-document">NRC front and back (one PDF, maximum 5 MB) *</label><input id="kyc-document" type="file" name="nrc_document" accept="application/pdf,.pdf" required></div>
        <div class="form-field"><label for="farm-photo">Farm Photo (optional, JPG, PNG or WebP, maximum 5 MB)</label><input id="farm-photo" type="file" name="farm_photo" accept="image/jpeg,image/png,image/webp"></div>
        <p class="field-hint">Verification files are private. Select files again if validation fails.</p>
    </fieldset>
    <script type="application/json" data-farm-locations>@json($locations)</script>
</fieldset>
