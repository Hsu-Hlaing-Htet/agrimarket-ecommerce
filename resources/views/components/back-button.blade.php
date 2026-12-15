@props(['href' => null, 'type' => 'button'])

@if($href)
    <a href="{{ $href }}" {{ $attributes->class(['button', 'button--quiet', 'back-button']) }}><x-admin.icon name="arrow-left" size="17" />Back</a>
@else
    <button type="{{ $type }}" {{ $attributes->class(['button', 'button--quiet', 'back-button']) }}><x-admin.icon name="arrow-left" size="17" />Back</button>
@endif
