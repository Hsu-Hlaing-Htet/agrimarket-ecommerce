@extends('layouts.admin', ['pageTitle' => 'Customer Feedback', 'breadcrumbs' => ['Admin', 'Support', 'Customer Feedback']])
@section('content')
<x-admin.page-heading title="{{ __('Customer Feedback') }}" description="{{ __('Review platform feedback and manage public testimonials.') }}" />
<x-form-errors />
<section class="admin-card" aria-label="{{ __('Customer feedback') }}">
    <x-admin.data-table :paginator="$feedback" :selectable="false" :page-size-enabled="true">
        <x-slot:toolbar>
            <form class="admin-table-toolbar" method="GET" action="{{ route('admin.feedback.index') }}" data-table-filter-form aria-label="{{ __('Search and filter customer feedback') }}">
                <input type="hidden" name="sort" value="{{ $sort }}" data-default-value="date" data-table-sort-field>
                <input type="hidden" name="direction" value="{{ $direction }}" data-default-value="desc" data-table-direction-field>
                <div class="admin-table-toolbar__search"><label class="sr-only" for="feedback-search">{{ __('Search customer or feedback') }}</label><div class="admin-search-field"><x-admin.icon name="search" size="18" /><input id="feedback-search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="120" placeholder="{{ __('Search customer or feedback') }}" data-table-search></div></div>
                <div class="admin-table-toolbar__actions">
                    <x-admin.dropdown-select id="feedback-status" name="status" label="Visibility" :value="$filters['status'] ?? ''" :options="[['value' => '', 'label' => 'All visibility'], ['value' => 'visible', 'label' => 'Visible'], ['value' => 'hidden', 'label' => 'Hidden']]" />
                    <x-admin.dropdown-select id="feedback-consent-filter" name="consent" label="Public consent" :value="$filters['consent'] ?? ''" :options="[['value' => '', 'label' => 'All consent'], ['value' => 'yes', 'label' => 'Consented'], ['value' => 'no', 'label' => 'Private']]" />
                    <x-button type="submit" variant="quiet" class="admin-toolbar-icon" title="{{ __('Apply filters') }}" aria-label="{{ __('Apply filters') }}"><x-admin.icon name="filter" size="18" /></x-button>
                    <x-button variant="quiet" class="admin-toolbar-icon" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}" :href="route('admin.feedback.index')" data-table-clear-filters><x-admin.icon name="refresh" size="18" /></x-button>
                    <x-admin.table-export :href="route('admin.feedback.index', [...request()->except(['page', 'export']), 'export' => 'csv'])" />
                </div>
            </form>
        </x-slot:toolbar>

        @if($feedback->isEmpty())
            <div class="admin-table-empty"><x-empty-state :title="filled($filters['search'] ?? null) || filled($filters['status'] ?? null) || filled($filters['consent'] ?? null) ? 'No matching feedback' : 'No feedback yet'" :message="filled($filters['search'] ?? null) || filled($filters['status'] ?? null) || filled($filters['consent'] ?? null) ? 'Try changing the search or filters.' : 'Customer feedback will appear here after submission.'" /></div>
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
                    <tr>
                        <td data-table-row-number>{{ $feedback->firstItem() + $loop->index }}</td>
                        <th scope="row">{{ $entry->customer->full_name }}</th>
                        <td><x-feedback.rating :value="$entry->rating" /></td>
                        <td><p class="line-clamp-2 break-words">{{ $entry->message }}</p></td>
                        <td>{{ $entry->public_consent ? 'Yes' : 'No' }}</td>
                        <td>{{ $entry->created_at->format('d M Y, H:i') }}</td>
                        <td data-feedback-visibility-badge><x-feedback.visibility-badge :feedback="$entry" /></td>
                        <td data-feedback-visibility-actions><x-feedback.moderation-actions :feedback="$entry" /></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif
    </x-admin.data-table>
</section>
@endsection
