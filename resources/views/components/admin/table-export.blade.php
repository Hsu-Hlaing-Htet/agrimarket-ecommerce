@props(['href'])
<x-button variant="quiet" :href="$href" title="{{ __('Export all matching records as CSV') }}" aria-label="{{ __('Export all matching records as CSV') }}" data-table-export>
    <x-admin.icon name="download" size="16" /> {{ __('Export') }}
</x-button>
