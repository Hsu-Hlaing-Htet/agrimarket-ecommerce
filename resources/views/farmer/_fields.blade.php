@php
    $farm = $farm ?? [];
    $fieldValue = function ($field) use ($farm) {
        $value = old('farm.'.$field, $farm[$field] ?? '');
        return is_scalar($value) ? $value : '';
    };
    $selectedProducts = old('farm.main_products', $farm['main_products'] ?? []);
    $selectedProducts = is_array($selectedProducts) ? $selectedProducts : [];
    $options = fn ($values) => collect($values)->map(fn ($value) => ['value' => $value, 'label' => $value])->all();
@endphp
<fieldset class="form-stack farmer-registration-fields" data-farmer-fields>
    <legend class="admin-section-heading">{{ __('Farm Information') }}</legend>
    <div data-farm-information>
    <div class="form-grid">
        <div class="form-field"><label for="farm-name">{{ __('Farm Name *') }}</label><input id="farm-name" name="farm[farm_name]" value="{{ $fieldValue('farm_name') }}" maxlength="160" required @error('farm.farm_name') aria-invalid="true" aria-describedby="farm-name-error" @enderror><x-forms.field-error name="farm.farm_name" id="farm-name-error" /></div>
    </div>
    <div class="form-grid">
        <div class="form-field"><label for="farm-size">{{ __('Farm Size (acres) *') }}</label><input id="farm-size" name="farm[farm_size_acres]" type="number" min="0.0001" max="99999999.9999" step="0.0001" value="{{ $fieldValue('farm_size_acres') }}" required @error('farm.farm_size_acres') aria-invalid="true" aria-describedby="farm-size-error" @enderror><x-forms.field-error name="farm.farm_size_acres" id="farm-size-error" /></div>
        <div class="form-field"><label for="farm-type">{{ __('Farm Type *') }}</label><x-admin.dropdown-select id="farm-type" name="farm[farm_type]" label="Farm Type" :value="$fieldValue('farm_type')" :options="$options(\App\Support\FarmerRegistration::TYPES)" :required="true" :invalid="$errors->has('farm.farm_type')" :described-by="$errors->has('farm.farm_type') ? 'farm-type-server-error' : null" /><x-forms.field-error name="farm.farm_type" id="farm-type-server-error" /></div>
        <div class="form-field"><label for="farm-ownership">{{ __('Ownership Type') }}</label><x-admin.dropdown-select id="farm-ownership" name="farm[ownership_type]" label="Ownership Type" :value="$fieldValue('ownership_type')" :options="array_merge([['value' => '', 'label' => 'Not specified']], $options(['Owned', 'Rented', 'Other']))" :invalid="$errors->has('farm.ownership_type')" :described-by="$errors->has('farm.ownership_type') ? 'farm-ownership-server-error' : null" /><x-forms.field-error name="farm.ownership_type" id="farm-ownership-server-error" /></div>
    </div>
    <fieldset class="form-field"><legend>{{ __('Main Agricultural Products *') }}</legend>
        <div class="farmer-product-options" data-farm-products>
        @foreach (\App\Support\FarmerRegistration::PRODUCTS as $product)
            <label><input type="checkbox" name="farm[main_products][]" value="{{ $product }}" @checked(in_array($product, $selectedProducts)) @if($loop->first && ($errors->has('farm.main_products') || $errors->has('farm.main_products.*'))) aria-invalid="true" aria-describedby="farm-products-error" @endif> {{ $product }}</label>
        @endforeach
        </div>
        @if ($errors->has('farm.main_products') || $errors->has('farm.main_products.*'))
            <span class="field-error" id="farm-products-error" data-server-field-error>{{ $errors->first('farm.main_products') ?: $errors->first('farm.main_products.*') }}</span>
        @endif
    </fieldset>
    <div class="form-field"><label for="farm-description">{{ __('Farm Description') }}</label><textarea id="farm-description" name="farm[description]" maxlength="5000" @error('farm.description') aria-invalid="true" aria-describedby="farm-description-error" @enderror>{{ $fieldValue('description') }}</textarea><x-forms.field-error name="farm.description" id="farm-description-error" /></div>
    </div>
    <fieldset class="form-stack" data-farm-kyc><legend class="admin-section-heading">{{ __('Verification Documents') }}</legend>
        <x-forms.nrc-selector id="kyc-nrc" name="nrc_number" :value="old('nrc_number', auth()->user()?->nrc ?? (isset($latest) ? $latest->nrc_number : ''))" />
        <div class="form-field"><label for="kyc-document">{{ __('NRC front and back (one PDF, maximum 5 MB) *') }}</label><input id="kyc-document" type="file" name="nrc_document" accept="application/pdf,.pdf" required @error('nrc_document') aria-invalid="true" aria-describedby="kyc-document-error" @enderror><x-forms.field-error name="nrc_document" id="kyc-document-error" /></div>
        <div class="form-field"><label for="farm-photo">{{ __('Farm Photo (optional, JPG, PNG or WebP, maximum 5 MB)') }}</label><input id="farm-photo" type="file" name="farm_photo" accept="image/jpeg,image/png,image/webp" @error('farm_photo') aria-invalid="true" aria-describedby="farm-photo-error" @enderror><x-forms.field-error name="farm_photo" id="farm-photo-error" /></div>
        <p class="field-hint">{{ __('Verification files are private. Select files again if validation fails.') }}</p>
    </fieldset>
</fieldset>
