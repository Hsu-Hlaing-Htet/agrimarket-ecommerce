@props(['href'])
<x-button variant="quiet" :href="$href" title="Export all matching records as CSV" aria-label="Export all matching records as CSV" data-table-export>
    <x-admin.icon name="download" size="16" /> Export
</x-button>
