@props(['paginator', 'selectable' => true, 'pageSizeEnabled' => false])

<div {{ $attributes->class(['admin-data-table']) }} data-data-table data-admin-data-table>
    <div class="admin-data-table__toolbar flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
        {{ $toolbar ?? '' }}
    </div>

    <div class="table-scroll admin-table-scroll admin-data-table__scroll" data-table-scroll>
        {{ $slot }}
    </div>

    <div class="admin-table-footer admin-data-table__footer px-4 py-3" data-data-table-footer>
        <x-admin.pagination :paginator="$paginator" :page-size-enabled="$pageSizeEnabled" />
        @if ($selectable)
            <span class="admin-data-table__selection-status" data-table-selection-status aria-live="polite">{{ __('No rows selected on this page.') }}</span>
        @endif
    </div>

    <p class="sr-only" data-table-sort-status aria-live="polite"></p>
</div>
