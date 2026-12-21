@php
    $modalContext = $modalContext ?? null;
    $idPrefix = $idPrefix ?? null;
    $useOldCategoryInput = $modalContext === null || old('category_modal_context') === $modalContext;
    $fieldId = fn (string $field): string => $idPrefix ? $idPrefix.'-'.$field : $field;
    $requestedStatus = $useOldCategoryInput
        ? old('status', $category->status ?? 'ACTIVE')
        : ($category->status ?? 'ACTIVE');
    $selectedStatus = in_array($requestedStatus, ['ACTIVE', 'INACTIVE'], true)
        ? $requestedStatus
        : ($category->status ?? 'ACTIVE');
@endphp

<x-form-errors :show="$useOldCategoryInput" :icon="$modalContext !== null" />

<form
    method="POST"
    action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
    class="form-stack"
    data-modal-form
>
    @csrf
    @if ($modalContext !== null)
        <input type="hidden" name="category_modal_context" value="{{ $modalContext }}">
    @endif
    @if ($category->exists)
        @method('PUT')
    @endif

    <div class="form-field">
        <label for="{{ $fieldId('name') }}">{{ __('Category name') }} <span class="required-mark">*</span></label>
        <input
            id="{{ $fieldId('name') }}"
            name="name"
            type="text"
            value="{{ $useOldCategoryInput ? old('name', $category->name) : $category->name }}"
            maxlength="120"
            required
            data-dialog-initial-focus
            @if ($useOldCategoryInput && $errors->has('name')) aria-invalid="true" aria-describedby="{{ $fieldId('name') }}-error" @endif
        >
        @if ($useOldCategoryInput && $errors->has('name'))
            <span class="field-error" id="{{ $fieldId('name') }}-error">{{ $errors->first('name') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="{{ $fieldId('description') }}">{{ __('Description') }} <span class="field-hint">{{ __('Optional') }}</span></label>
        <textarea
            id="{{ $fieldId('description') }}"
            name="description"
            maxlength="5000"
            @if ($useOldCategoryInput && $errors->has('description')) aria-invalid="true" aria-describedby="{{ $fieldId('description') }}-error" @endif
        >{{ $useOldCategoryInput ? old('description', $category->description) : $category->description }}</textarea>
        @if ($useOldCategoryInput && $errors->has('description'))
            <span class="field-error" id="{{ $fieldId('description') }}-error">{{ $errors->first('description') }}</span>
        @endif
    </div>

    <div class="form-field">
        <label for="{{ $fieldId('status') }}">{{ __('Status') }} <span class="required-mark">*</span></label>
        <select
            id="{{ $fieldId('status') }}"
            name="status"
            required
            @if ($useOldCategoryInput && $errors->has('status')) aria-invalid="true" aria-describedby="{{ $fieldId('status') }}-error" @endif
        >
            <option value="ACTIVE" @selected($selectedStatus === 'ACTIVE')>{{ __('Active') }}</option>
            <option value="INACTIVE" @selected($selectedStatus === 'INACTIVE')>{{ __('Inactive') }}</option>
        </select>
        @if ($useOldCategoryInput && $errors->has('status'))
            <span class="field-error" id="{{ $fieldId('status') }}-error">{{ $errors->first('status') }}</span>
        @endif
    </div>

    <div class="form-actions">
        <x-button type="submit" data-modal-submit data-modal-loading-text="Saving...">
            <span data-modal-submit-label>{{ $category->exists ? 'Save changes' : 'Create category' }}</span>
        </x-button>
        @if ($modalContext !== null)
            <x-button type="button" variant="quiet" data-dialog-close>{{ __('Cancel') }}</x-button>
        @else
            <x-button variant="quiet" href="{{ route('admin.categories.index') }}">{{ __('Cancel') }}</x-button>
        @endif
    </div>
</form>
