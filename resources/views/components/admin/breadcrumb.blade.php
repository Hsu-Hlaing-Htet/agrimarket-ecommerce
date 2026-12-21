@props(['items' => []])

<nav class="admin-breadcrumb" aria-label="{{ __('Breadcrumb') }}">
    <ol>
        @foreach ($items as $index => $item)
            <li @if ($loop->last) aria-current="page" @endif>{{ __($item) }}</li>
        @endforeach
    </ol>
</nav>
