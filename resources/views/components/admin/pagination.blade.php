@props(['pagination' => null, 'perPage' => 15, 'pageSizeEnabled' => false])

<div class="admin-data-table__actions flex w-full min-w-0 flex-wrap items-center justify-end gap-x-4 gap-y-2 md:justify-self-end xl:flex-nowrap">
    <div class="admin-data-table__page-size">
        <span>Rows per page</span>
        <x-admin.dropdown-select
            id="data-table-page-size"
            label="Rows per page"
            @if ($pageSizeEnabled) name="per_page" data-table-page-size @endif
            :value="$perPage"
            :disabled="! $pageSizeEnabled"
            :title="$pageSizeEnabled ? null : 'Changing page size is not available yet.'"
            :options="[
                ['value' => 15, 'label' => '15'],
                ['value' => 30, 'label' => '30'],
                ['value' => 50, 'label' => '50'],
            ]"
        />
    </div>
    @if ($pagination && trim((string) $pagination) !== '')
        <div class="admin-data-table__pagination admin-pagination" data-table-pagination>{{ $pagination }}</div>
    @endif
</div>
