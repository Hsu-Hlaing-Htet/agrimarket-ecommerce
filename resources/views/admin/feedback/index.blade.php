@extends('layouts.admin', ['pageTitle' => 'Customer Feedback', 'breadcrumbs' => ['Admin', 'Support', 'Customer Feedback']])
@section('content')
<x-admin.page-heading title="Customer Feedback" description="Review platform feedback and manage public testimonials." />
<x-form-errors />
<section class="admin-card" aria-label="Customer feedback">
    <x-admin.data-table :from="$feedback->firstItem()" :to="$feedback->lastItem()" :total="$feedback->total()" :per-page="$feedback->perPage()" :selectable="false" :page-size-enabled="true">
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('admin.feedback.index') }}" data-table-filter-form aria-label="Search and filter customer feedback">
                <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="date" data-table-sort-field>
                <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="desc" data-table-direction-field>
                <div class="admin-table-toolbar__search"><label class="sr-only" for="feedback-search">Search customer or feedback</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="feedback-search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="Search customer or feedback" data-table-search></div></div>
                <div class="admin-table-toolbar__actions">
                    <x-admin.dropdown-select id="feedback-status" name="status" label="Moderation status" :value="$filters['status'] ?? ''" :options="[['value' => '', 'label' => 'All statuses'], ...array_map(fn ($status) => ['value' => $status, 'label' => ucfirst(strtolower($status))], \App\Models\CustomerFeedback::STATUSES)]" />
                    <x-admin.dropdown-select id="feedback-consent-filter" name="consent" label="Public consent" :value="$filters['consent'] ?? ''" :options="[['value' => '', 'label' => 'All consent'], ['value' => 'yes', 'label' => 'Consented'], ['value' => 'no', 'label' => 'Private']]" />
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="Apply filters" aria-label="Apply filters"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button variant="quiet" :href="route('admin.feedback.index', request()->query())" data-table-refresh>Refresh</x-button>
                    <x-button variant="quiet" class="admin-toolbar-icon" title="Reset filters" aria-label="Reset filters" :href="route('admin.feedback.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                </div>
            </form>
        </x-slot:toolbar>
        <x-slot:pagination>{{ $feedback->links() }}</x-slot:pagination>
        @if($feedback->isEmpty())
            <div class="admin-table-empty"><x-empty-state title="No feedback found" message="Customer feedback will appear here. Try adjusting active filters." /></div>
        @else
            <table class="ui-table admin-data-table__table" data-data-table-grid data-server-sort data-row-number-start="{{ $feedback->firstItem() }}">
                <thead><tr>
                    <x-admin.table-heading label="No." column="row-number" :sortable="false" :resizable="false" min-width="64" />
                    @foreach(['customer' => ['Customer', 170], 'rating' => ['Rating', 140], 'message' => ['Feedback', 260], 'consent' => ['Public Consent', 145], 'date' => ['Submitted At', 170], 'status' => ['Status', 135]] as $column => [$label, $width])
                        <x-admin.table-heading :label="$label" :column="$column" :min-width="$width" :default-sort="$sort === $column ? $direction : null" />
                    @endforeach
                    <x-admin.table-heading label="Actions" column="actions" :sortable="false" min-width="130" />
                </tr></thead>
                <tbody>
                @foreach($feedback as $entry)
                    <tr class="admin-order-row" data-admin-order-href="{{ route('admin.feedback.show', $entry) }}">
                        <td data-table-row-number>{{ $feedback->firstItem() + $loop->index }}</td>
                        <th scope="row"><a href="{{ route('admin.feedback.show', $entry) }}">{{ $entry->customer->full_name }}</a></th>
                        <td><x-feedback.rating :value="$entry->rating" /></td>
                        <td><p class="line-clamp-2 break-words">{{ $entry->message }}</p></td>
                        <td>{{ $entry->public_consent ? 'Yes' : 'No' }}</td>
                        <td>{{ $entry->created_at->format('d M Y, H:i') }}</td>
                        <td><x-admin.status-badge :status="$entry->status" /></td>
                        <td><x-feedback.moderation-actions :feedback="$entry" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
@endsection
