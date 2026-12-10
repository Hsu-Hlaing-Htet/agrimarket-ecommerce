@props(['label'])

<details {{ $attributes->class(['ui-dropdown']) }}>
    <summary>{{ $label }}</summary>
    <div class="ui-dropdown__panel">{{ $slot }}</div>
</details>
