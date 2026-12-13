@extends('layouts.admin', ['pageTitle' => 'Farmers', 'breadcrumbs' => ['Admin', 'Farmers']])
@section('content')
<x-admin.page-heading title="Farmers" />
<nav class="farmer-tabs" aria-label="Farmer applications">
    <a href="{{ route('admin.farmers.index', ['tab' => 'verified']) }}" @if ($tab === 'verified') aria-current="page" @endif data-farmer-link>Verified Farmers</a>
    <a href="{{ route('admin.farmers.index', ['tab' => 'new']) }}" @if ($tab === 'new') aria-current="page" @endif data-farmer-link>New Registrations <span aria-label="{{ $pendingCount }} pending applications">{{ $pendingCount }}</span></a>
</nav>
<section class="admin-card" aria-label="{{ $tab === 'verified' ? 'Verified Farmers' : 'New Registrations' }}">
<x-admin.data-table :from="$farmers->firstItem()" :to="$farmers->lastItem()" :total="$farmers->total()" :per-page="$farmers->perPage()" :selectable="false" data-farmer-table>
    <x-slot:toolbar>
        <form method="GET" action="{{ route('admin.farmers.index') }}" class="admin-table-toolbar" data-farmer-filter>
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div class="admin-search-field admin-table-toolbar__search"><label class="sr-only" for="farmer-search">Search farmers</label><x-admin.icon name="search" size="18" /><input id="farmer-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="Search name, email, phone or farm"></div>
            <div class="admin-table-toolbar__actions">
                <x-admin.dropdown-select id="farmer-status" name="status" :label="$tab === 'verified' ? 'Account status' : 'Application status'" :value="$filters['status'] ?? ''" :options="array_merge([['value' => '', 'label' => 'All statuses']], array_map(fn ($status) => ['value' => $status, 'label' => ucfirst(strtolower($status))], $statuses))" />
                <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters"><x-admin.icon name="filter" size="18" /></x-button>
                <x-button variant="quiet" class="admin-toolbar-icon" :href="route('admin.farmers.index', ['tab' => $tab])" data-farmer-link title="Reset filters" aria-label="Reset filters"><x-admin.icon name="refresh" size="18" /></x-button>
            </div>
        </form>
    </x-slot:toolbar>
    <x-slot:pagination>{{ $farmers->links() }}</x-slot:pagination>
    @if ($farmers->isEmpty())
        <div class="admin-table-empty"><x-empty-state title="No matching farmers" message="Try another search or filter. Applications appear here after submission." /></div>
    @else
        <table class="ui-table admin-data-table__table admin-user-table" data-data-table-grid>
            <thead><tr>
                @foreach (['No.', 'Full Name', 'Email', 'Phone Number', 'Farm Name', $tab === 'verified' ? 'Account Status' : 'Registration Date', $tab === 'verified' ? 'Approved Date' : 'Application Status'] as $heading)
                    <th scope="col" data-min-width="{{ in_array($heading, ['Email', 'Farm Name', 'Full Name']) ? 160 : 100 }}">{{ $heading }}</th>
                @endforeach
            </tr></thead>
            <tbody>
            @foreach ($farmers as $farmer)
                @php($detailUrl = route('admin.farmers.show', array_merge(['farmer' => $farmer], request()->only(['tab', 'search', 'status', 'page']))))
                <tr data-farmer-row tabindex="0" aria-label="View {{ $farmer->full_name }}">
                    <td>{{ $farmers->firstItem() + $loop->index }}</td><td><a href="{{ $detailUrl }}" data-farmer-link>{{ $farmer->full_name }}</a></td><td>{{ $farmer->email }}</td><td>{{ $farmer->phone ?: '—' }}</td><td>{{ $farmer->farmerProfile?->farm_name ?? '—' }}</td>
                    @if ($tab === 'verified')
                        <td><x-admin.status-badge :status="$farmer->account_status" /></td><td>{{ $farmer->latestKycSubmission->reviewed_at?->format('d/m/y') ?? '—' }}</td>
                    @else
                        <td>{{ $farmer->created_at->format('d/m/y') }}</td><td><x-admin.status-badge :status="$farmer->latestKycSubmission->status" /></td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</x-admin.data-table>
</section>
@endsection
