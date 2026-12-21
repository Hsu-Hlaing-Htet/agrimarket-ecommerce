@extends('layouts.admin', ['pageTitle' => 'Contact Inquiries', 'breadcrumbs' => ['Admin', 'Support', 'Contact Inquiries']])

@section('content')
<x-admin.page-heading title="Contact Inquiries" description="View and manage incoming inquiries." />
<section class="admin-card" aria-label="{{ __('Contact Inquiries') }}">
    <x-admin.data-table :paginator="$inquiries" :selectable="false" :page-size-enabled="true">
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('admin.contact-inquiries.index') }}" aria-label="{{ __('Search and filter inquiries') }}" data-table-filter-form>
                <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="date" data-table-sort-field>
                <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="desc" data-table-direction-field>
                <div class="admin-table-toolbar__search">
                    <label class="sr-only" for="admin-inquiry-search">{{ __('Search inquiries') }}</label>
                    <div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="admin-inquiry-search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="{{ __('Search name, email, phone, subject or message') }}" data-table-search></div>
                </div>
                <div class="admin-table-toolbar__actions">
                    <x-admin.dropdown-select id="admin-inquiry-status" name="status" label="Filter by status" :value="$filters['status'] ?? ''" :options="[['value' => '', 'label' => 'All statuses'], ['value' => 'unread', 'label' => 'Unread'], ['value' => 'read', 'label' => 'Read']]" />
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="{{ __('Apply filters') }}" aria-label="{{ __('Apply filters') }}"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button variant="quiet" class="admin-toolbar-icon" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}" :href="route('admin.contact-inquiries.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                </div>
            </form>
        </x-slot:toolbar>

        @if($inquiries->isEmpty())
            <div class="admin-table-empty"><x-empty-state :title="$hasFilters ? 'No matching inquiries' : 'No inquiries yet'" :message="$hasFilters ? 'Try changing the search or filters.' : 'Messages sent through Contact Us will appear here.'" /></div>
        @else
            <table class="ui-table admin-data-table__table" data-data-table-grid data-server-sort data-row-number-start="{{ $inquiries->firstItem() }}">
                <thead><tr>
                    <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                    @foreach(['name' => ['Full Name', 150], 'email' => ['Email Address', 190], 'phone' => ['Phone Number', 130], 'subject' => ['Subject', 180], 'status' => ['Status', 100], 'date' => ['Submitted Date', 155]] as $column => [$label, $minWidth])
                        <x-admin.table-heading :label="$label" :column="$column" :min-width="$minWidth" :default-sort="$sort === $column ? $direction : null" />
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach($inquiries as $inquiry)
                        @php($detailUrl = route('admin.contact-inquiries.show', ['contactMessage' => $inquiry, ...$listQuery]))
                        <tr class="admin-order-row" data-admin-order-href="{{ $detailUrl }}">
                            <td class="admin-data-table__row-number" data-table-row-number>{{ $inquiries->firstItem() + $loop->index }}</td>
                            <th scope="row"><a href="{{ $detailUrl }}">{{ $inquiry->name }}</a></th>
                            <td>{{ $inquiry->email }}</td><td>{{ $inquiry->phone }}</td><td>{{ $inquiry->subject }}</td>
                            <td><x-admin.status-badge :status="$inquiry->read_at ? 'READ' : 'PENDING'" :label="$inquiry->read_at ? 'Read' : 'Unread'" /></td>
                            <td><time datetime="{{ $inquiry->created_at->toAtomString() }}">{{ $inquiry->created_at->format('d M Y, H:i') }}</time></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
@endsection
