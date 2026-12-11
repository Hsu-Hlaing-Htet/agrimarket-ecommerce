@props([
    'label',
    'column',
    'type' => 'text',
    'defaultSort' => null,
    'sortable' => true,
    'resizable' => true,
    'minWidth' => 100,
])

<th
    scope="col"
    data-table-column="{{ $column }}"
    data-sort-type="{{ $type }}"
    data-min-width="{{ $minWidth }}"
    @if ($sortable) aria-sort="{{ $defaultSort === 'asc' ? 'ascending' : ($defaultSort === 'desc' ? 'descending' : 'none') }}" @endif
>
    @if ($sortable)
        <button
            class="admin-data-table__sort-button"
            type="button"
            data-table-sort="{{ $column }}"
            data-sort-direction="{{ $defaultSort ?? '' }}"
            aria-label="Sort current page by {{ $label }}"
            title="Sort current page by {{ $label }}"
        >
            <span>{{ $label }}</span>
            <x-admin.icon name="sort" size="15" />
        </button>
    @else
        <span class="admin-data-table__heading-label">{{ $label }}</span>
    @endif

    @if ($resizable)
        <span
            class="admin-data-table__resize-handle"
            role="separator"
            aria-orientation="vertical"
            aria-label="Resize {{ $label }} column"
            tabindex="0"
            data-column-resizer
        ></span>
    @endif
</th>
