@props(['tone' => 'info', 'role' => 'status'])

<div {{ $attributes->class(['ui-alert', 'ui-alert--'.$tone]) }} role="{{ $role }}">
    {{ $slot }}
</div>
