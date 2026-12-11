@props(['from' => null, 'to' => null, 'total' => 0, 'perPage' => 15])

<div {{ $attributes->class(['admin-data-table']) }} data-admin-data-table>
    <div class="admin-data-table__toolbar flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
        {{ $toolbar ?? '' }}
    </div>

    <div class="admin-table-scroll admin-data-table__scroll" data-table-scroll>
        {{ $slot }}
    </div>

    <div class="admin-table-footer admin-data-table__footer flex flex-col items-start justify-between gap-[14px] px-4 py-3 sm:flex-row sm:items-center">
        <p>Showing {{ $from ?? 0 }}–{{ $to ?? 0 }} of {{ number_format($total) }}</p>
        <span class="admin-data-table__selection-status" data-table-selection-status aria-live="polite">No rows selected on this page.</span>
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
        {{ $pagination ?? '' }}
    </div>

    <p class="sr-only" data-table-sort-status aria-live="polite"></p>
</div>
