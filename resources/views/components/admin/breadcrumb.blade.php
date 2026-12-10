@props(['items' => []])

<nav class="admin-breadcrumb" aria-label="Breadcrumb">
    <ol>
        @foreach ($items as $index => $item)
            <li @if ($loop->last) aria-current="page" @endif>{{ $item }}</li>
        @endforeach
    </ol>
</nav>
