@props(['from' => null, 'to' => null, 'total' => 0, 'perPage' => 15])

<div {{ $attributes->class(['admin-data-table']) }} data-admin-data-table>
    <div class="admin-data-table__toolbar flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
        {{ $toolbar ?? '' }}
    </div>

    <div class="admin-table-scroll admin-data-table__scroll" data-table-scroll>
        {{ $slot }}
    </div>

    <div class="admin-table-footer admin-data-table__footer flex flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
        <p>Showing {{ $from ?? 0 }}–{{ $to ?? 0 }} of {{ number_format($total) }}</p>
        <span class="admin-data-table__selection-status" data-table-selection-status aria-live="polite">No rows selected on this page.</span>
        <label class="admin-data-table__page-size">
            <span>Rows per page</span>
            <select aria-label="Rows per page" disabled title="Changing page size is not available yet.">
                <option value="15" @selected((int) $perPage === 15)>15</option>
                <option value="30" @selected((int) $perPage === 30)>30</option>
                <option value="50" @selected((int) $perPage === 50)>50</option>
            </select>
        </label>
        {{ $pagination ?? '' }}
    </div>

    <p class="sr-only" data-table-sort-status aria-live="polite"></p>
</div>
