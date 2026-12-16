@extends('layouts.app', ['title' => 'Customer Feedback · AgriMarket'])
@section('content')
<div class="page-shell customer-profile">
    <x-admin.page-heading title="Customer Feedback" description="Share your overall AgriMarket experience." />
    <section class="admin-card p-5 sm:p-6" aria-label="Submit customer feedback">
        @include('customer.feedback._form')
    </section>
    <section class="admin-card mt-6 p-5 sm:p-6" aria-labelledby="submitted-feedback-title">
        <h2 class="mb-4 text-lg font-semibold" id="submitted-feedback-title">Your Feedback</h2>
        @forelse($feedback as $entry)
            <article class="border-b border-[var(--border)] py-5 first:pt-0 last:border-0">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-feedback.rating :value="$entry->rating" />
                    <div class="flex items-center gap-3"><x-admin.status-badge :status="$entry->status" /><x-button variant="quiet" :href="route('customer.feedback.edit', $entry)"><x-admin.icon name="edit" size="16" />Edit</x-button></div>
                </div>
                <p class="my-3 whitespace-pre-line break-words">{{ $entry->message }}</p>
                <p class="field-hint">Public consent: {{ $entry->public_consent ? 'Yes' : 'No' }} · Submitted {{ $entry->created_at->format('d M Y, H:i') }}</p>
                @if($entry->moderated_at)<p class="field-hint">Reviewed {{ $entry->moderated_at->format('d M Y, H:i') }}</p>@endif
            </article>
        @empty
            <x-empty-state title="No feedback submitted" message="Your feedback and moderation status will appear here." />
        @endforelse
        {{ $feedback->links() }}
    </section>
</div>
@endsection
