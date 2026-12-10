@props(['label', 'tone' => 'neutral'])

<span {{ $attributes->class(['status-indicator', 'status-indicator--'.$tone]) }}>{{ $label }}</span>
