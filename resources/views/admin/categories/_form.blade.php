<x-form-errors />

<form
    method="POST"
    action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
    class="form-stack"
>
    @csrf
    @if ($category->exists)
        @method('PUT')
    @endif

    <div class="form-field">
        <label for="name">Category name <span class="required-mark">*</span></label>
        <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}" maxlength="120" required @if ($errors->has('name')) aria-invalid="true" @endif>
        @error('name') <span class="field-error">{{ $message }}</span> @enderror
    </div>

    <div class="form-field">
        <label for="description">Description <span class="field-hint">Optional</span></label>
        <textarea id="description" name="description" maxlength="5000" @if ($errors->has('description')) aria-invalid="true" @endif>{{ old('description', $category->description) }}</textarea>
        @error('description') <span class="field-error">{{ $message }}</span> @enderror
    </div>

    <div class="form-field">
        <label for="status">Status <span class="required-mark">*</span></label>
        <select id="status" name="status" required @if ($errors->has('status')) aria-invalid="true" @endif>
            <option value="ACTIVE" @selected(old('status', $category->status ?? 'ACTIVE') === 'ACTIVE')>Active</option>
            <option value="INACTIVE" @selected(old('status', $category->status ?? 'ACTIVE') === 'INACTIVE')>Inactive</option>
        </select>
        @error('status') <span class="field-error">{{ $message }}</span> @enderror
    </div>

    <div class="form-actions">
        <x-button type="submit">{{ $category->exists ? 'Save changes' : 'Create category' }}</x-button>
        <x-button variant="quiet" href="{{ route('admin.categories.index') }}">Cancel</x-button>
    </div>
</form>
