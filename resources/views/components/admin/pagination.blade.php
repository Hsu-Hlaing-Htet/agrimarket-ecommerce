@props(['paginator', 'pageSizeEnabled' => false])
@php
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $pages = array_values(array_unique(array_merge([1, $last], range(max(1, $current - 1), min($last, $current + 1)))));
    sort($pages);
@endphp

<div {{ $attributes->class(['admin-pagination-bar']) }}>
    <p class="admin-pagination-bar__count">{{ __('Showing :first–:last of :total', ['first' => $paginator->firstItem() ?? 0, 'last' => $paginator->lastItem() ?? 0, 'total' => number_format($paginator->total())]) }}</p>
    <div class="admin-pagination-bar__controls">
        @if ($pageSizeEnabled)
            <x-admin.dropdown-select
                :id="'data-table-page-size-'.spl_object_id($paginator)"
                :label="__('Rows per page')"
                name="per_page"
                data-table-page-size
                :value="$paginator->perPage()"
                :options="[['value' => 15, 'label' => '15'], ['value' => 30, 'label' => '30'], ['value' => 50, 'label' => '50']]"
            />
        @endif
        @if ($paginator->hasPages())
            <nav class="admin-pagination" data-table-pagination aria-label="{{ __('Page navigation') }}">
                @if ($paginator->onFirstPage())
                    <span class="admin-pagination__button" aria-disabled="true" aria-label="{{ __('Previous page') }}"><x-admin.icon name="chevron-left" size="16" /></span>
                @else
                    <a class="admin-pagination__button" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('Previous page') }}"><x-admin.icon name="chevron-left" size="16" /></a>
                @endif
                @php($previous = 0)
                @foreach ($pages as $page)
                    @if ($page > $previous + 1)<span class="admin-pagination__ellipsis" aria-hidden="true">…</span>@endif
                    @if ($page === $current)
                        <span class="admin-pagination__button" aria-current="page" aria-label="{{ __('Page :page', ['page' => $page]) }}">{{ $page }}</span>
                    @else
                        <a class="admin-pagination__button" href="{{ $paginator->url($page) }}" aria-label="{{ __('Page :page', ['page' => $page]) }}">{{ $page }}</a>
                    @endif
                    @php($previous = $page)
                @endforeach
                @if ($paginator->hasMorePages())
                    <a class="admin-pagination__button" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('Next page') }}"><x-admin.icon name="chevron-right" size="16" /></a>
                @else
                    <span class="admin-pagination__button" aria-disabled="true" aria-label="{{ __('Next page') }}"><x-admin.icon name="chevron-right" size="16" /></span>
                @endif
            </nav>
        @endif
    </div>
</div>
