@extends('layouts.admin', ['pageTitle' => 'Farmers', 'breadcrumbs' => ['Admin', 'Farmers']])
@section('content')
<x-admin.page-heading title="{{ __('Farmers') }}" />
<nav class="farmer-tabs" aria-label="{{ __('Farmer applications') }}" data-farmer-pending-url="{{ route('admin.farmers.index', ['pending_count' => 1]) }}">
    <a href="{{ route('admin.farmers.index', ['tab' => 'verified']) }}" @if ($tab === 'verified') aria-current="page" @endif data-farmer-link>{{ __('Verified Farmers') }}</a>
    <a href="{{ route('admin.farmers.index', ['tab' => 'new']) }}" @if ($tab === 'new') aria-current="page" @endif data-farmer-link>{{ __('New Registrations') }} <span class="portal-notification-button__count farmer-tabs__count" data-farmer-pending-count aria-live="polite" aria-label="{{ $pendingCount }} pending applications" @if ($pendingCount === 0) hidden @endif>{{ $pendingCount }}</span></a>
</nav>
<section class="admin-card" aria-label="{{ $tab === 'verified' ? 'Verified Farmers' : 'New Registrations' }}">
<x-admin.data-table :paginator="$farmers" :selectable="false" data-farmer-table>
    <x-slot:toolbar>
        <form method="GET" action="{{ route('admin.farmers.index') }}" class="admin-table-toolbar" data-farmer-filter>
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'date' }}" data-table-sort-field>
            <input type="hidden" name="direction" value="{{ $filters['direction'] ?? 'asc' }}" data-table-direction-field>
            <div class="admin-search-field admin-table-toolbar__search"><label class="sr-only" for="farmer-search">{{ __('Search farmers') }}</label><x-admin.icon name="search" size="18" /><input id="farmer-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="{{ __('Search name, email, phone or farm') }}"></div>
            <div class="admin-table-toolbar__actions">
                <x-admin.dropdown-select id="farmer-status" name="status" :label="$tab === 'verified' ? 'Account status' : 'Application status'" :value="$filters['status'] ?? ''" :options="array_merge([['value' => '', 'label' => 'All statuses']], array_map(fn ($status) => ['value' => $status, 'label' => ucfirst(strtolower($status))], $statuses))" />
                <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="{{ __('Apply filters') }}" aria-label="{{ __('Apply filters') }}"><x-admin.icon name="filter" size="18" /></x-button>
                <x-button variant="quiet" class="admin-toolbar-icon" :href="route('admin.farmers.index', ['tab' => $tab])" data-farmer-link title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}"><x-admin.icon name="refresh" size="18" /></x-button>
                <x-admin.table-export :href="route('admin.farmers.index', [...request()->except(['page', 'export']), 'tab' => $tab, 'export' => 'csv'])" />
            </div>
        </form>
    </x-slot:toolbar>

    @if ($farmers->isEmpty())
        <div class="admin-table-empty"><x-empty-state
            :title="filled($filters['search'] ?? null) || filled($filters['status'] ?? null) ? 'No matching farmers' : ($tab === 'verified' ? 'No verified farmers yet' : 'No new registrations')"
            :message="filled($filters['search'] ?? null) || filled($filters['status'] ?? null) ? 'Try another search or status filter.' : 'Farmer applications will appear here when available.'"
        /></div>
    @else
        <table class="ui-table admin-data-table__table admin-user-table" data-data-table-grid data-server-sort data-row-number-start="{{ $farmers->firstItem() ?? 1 }}">
            <thead><tr>
                <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                <x-admin.table-heading label="Full Name" column="name" min-width="160" />
                <x-admin.table-heading label="Email" column="email" min-width="190" />
                <x-admin.table-heading label="Phone Number" column="phone" min-width="130" />
                <x-admin.table-heading label="Farm Name" column="farm" min-width="160" />
                @if ($tab === 'verified')
                    <x-admin.table-heading label="Account Status" column="status" min-width="130" />
                    <x-admin.table-heading label="Approved Date" column="date" type="number" min-width="130" />
                @else
                    <x-admin.table-heading label="Registration Date" column="date" type="number" min-width="150" />
                    <x-admin.table-heading label="Application Status" column="status" min-width="150" />
                @endif
            </tr></thead>
            <tbody>
            @foreach ($farmers as $farmer)
                @php($detailUrl = route('admin.farmers.show', array_merge(['farmer' => $farmer], request()->only(['tab', 'search', 'status', 'sort', 'direction', 'page']))))
                <tr data-farmer-row tabindex="0" aria-label="{{ __('View :name', ['name' => $farmer->full_name]) }}">
                    <td class="admin-data-table__row-number" data-table-row-number>{{ $farmers->firstItem() + $loop->index }}</td><td data-sort-value="{{ $farmer->full_name }}"><a href="{{ $detailUrl }}" data-farmer-link>{{ $farmer->full_name }}</a></td><td>{{ $farmer->email }}</td><td>{{ $farmer->phone ?: '—' }}</td><td>{{ $farmer->farmerProfile?->farm_name ?? '—' }}</td>
                    @if ($tab === 'verified')
                        <td data-sort-value="{{ $farmer->account_status }}"><x-admin.status-badge :status="$farmer->account_status" /></td><td data-sort-value="{{ $farmer->latestKycSubmission->reviewed_at?->getTimestamp() ?? 0 }}">{{ $farmer->latestKycSubmission->reviewed_at?->format('d/m/y') ?? '—' }}</td>
                    @else
                        <td data-sort-value="{{ $farmer->created_at->getTimestamp() }}">{{ $farmer->created_at->format('d/m/y') }}</td><td data-sort-value="{{ $farmer->latestKycSubmission->status }}"><x-admin.status-badge :status="$farmer->latestKycSubmission->status" /></td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</x-admin.data-table>
</section>
@endsection
