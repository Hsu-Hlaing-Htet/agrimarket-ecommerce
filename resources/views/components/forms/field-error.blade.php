@props(['name', 'id'])

@error($name)
    <span id="{{ $id }}" class="field-error" data-server-field-error>{{ $message }}</span>
@enderror
