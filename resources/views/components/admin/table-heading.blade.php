@props([
    'label',
    'column',
    'type' => 'text',
    'defaultSort' => null,
    'sortable' => true,
    'resizable' => true,
    'minWidth' => 100,
    'widthWeight' => null,
    'contentWidthLimit' => null,
])

<th
    scope="col"
    data-table-column="{{ $column }}"
    data-sort-type="{{ $type }}"
    data-min-width="{{ $minWidth }}"
    data-width-weight="{{ $widthWeight ?? $minWidth }}"
    data-content-width-limit="{{ $contentWidthLimit ?? '' }}"
    @if ($sortable) aria-sort="{{ $defaultSort === 'asc' ? 'ascending' : ($defaultSort === 'desc' ? 'descending' : 'none') }}" @endif
>
    @if ($sortable)
        <button
            class="admin-data-table__sort-button"
            type="button"
            data-table-sort="{{ $column }}"
            data-sort-direction="{{ $defaultSort ?? '' }}"
            aria-label="{{ __('Sort by :label', ['label' => __($label)]) }}"
            title="{{ __('Sort by :label', ['label' => __($label)]) }}"
        >
            <span>{{ __($label) }}</span>
            <x-admin.icon name="sort" size="15" />
        </button>
    @else
        <span class="admin-data-table__heading-label">{{ __($label) }}</span>
    @endif

    @if ($resizable)
        <span
            class="data-table__resize-handle admin-data-table__resize-handle"
            role="separator"
            aria-orientation="vertical"
            aria-label="{{ __('Resize :label column', ['label' => __($label)]) }}"
            tabindex="0"
            data-column-resizer
        ></span>
    @endif
</th>
