@props(['from' => null, 'to' => null, 'total' => 0, 'perPage' => 15, 'selectable' => true])

<div {{ $attributes->class(['admin-data-table']) }} data-data-table data-admin-data-table>
    <div class="admin-data-table__toolbar flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
        {{ $toolbar ?? '' }}
    </div>

    <div class="table-scroll admin-table-scroll admin-data-table__scroll" data-table-scroll>
        {{ $slot }}
    </div>

    <div class="admin-table-footer admin-data-table__footer grid grid-cols-1 gap-x-4 gap-y-3 px-4 py-3 {{ $selectable ? 'md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]' : 'md:grid-cols-[minmax(0,1fr)_auto]' }} md:items-center" data-data-table-footer>
        <p>Showing {{ $from ?? 0 }}–{{ $to ?? 0 }} of {{ number_format($total) }}</p>
        @if ($selectable)
            <span class="admin-data-table__selection-status justify-self-center text-center" data-table-selection-status aria-live="polite">No rows selected on this page.</span>
        @endif
        <div class="admin-data-table__actions flex w-full min-w-0 flex-wrap items-center justify-end gap-x-4 gap-y-2 md:justify-self-end xl:flex-nowrap">
            <div class="admin-data-table__page-size">
                <span>Rows per page</span>
                <x-admin.dropdown-select
                    id="data-table-page-size"
                    label="Rows per page"
                    :value="$perPage"
                    :options="[
                        ['value' => 15, 'label' => '15'],
                        ['value' => 30, 'label' => '30'],
                        ['value' => 50, 'label' => '50'],
                    ]"
                    :disabled="true"
                    title="Changing page size is not available yet."
                />
            </div>
            @if (isset($pagination) && trim((string) $pagination) !== '')
                <div class="admin-data-table__pagination" data-table-pagination>{{ $pagination }}</div>
            @endif
        </div>
    </div>

    <p class="sr-only" data-table-sort-status aria-live="polite"></p>
</div>
