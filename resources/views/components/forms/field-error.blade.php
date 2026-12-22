@props(['name', 'id'])

@error($name)
    <span id="{{ $id }}" class="field-error" role="alert" data-server-field-error>{{ $message }}</span>
@enderror
