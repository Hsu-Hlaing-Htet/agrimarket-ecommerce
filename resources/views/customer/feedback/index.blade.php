@extends('layouts.app', ['title' => 'Customer Feedback · AgriMarket'])
@section('content')
<div class="page-shell feedback-page" data-ajax-listing="{{ route('customer.feedback.index') }}">
    <header class="feedback-page__heading"><h1>{{ __('Your opinion matters.') }}</h1><p>{{ __('Share your AgriMarket experience.') }}</p></header>
    <section class="admin-card feedback-page__panel" aria-label="{{ __('Submit customer feedback') }}">
        @include('customer.feedback._form')
    </section>
    <section class="admin-card feedback-page__panel feedback-page__history" aria-labelledby="submitted-feedback-title" data-ajax-part="results">
        <h2 id="submitted-feedback-title">{{ __('Your feedback') }}</h2>
        @forelse($feedback as $entry)
            <article class="feedback-page__entry">
                <div class="feedback-page__entry-heading">
                    <x-feedback.rating :value="$entry->rating" />
                    <div class="feedback-page__entry-actions"><x-feedback.visibility-badge :feedback="$entry" /><x-button variant="quiet" :href="route('customer.feedback.edit', $entry)"><x-admin.icon name="edit" size="16" />{{ __('Edit') }}</x-button></div>
                </div>
                <p class="feedback-page__message">{{ $entry->message }}</p>
                <p class="field-hint">{{ $entry->created_at->format('d M Y, H:i') }} · Public display {{ $entry->public_consent ? 'allowed' : 'not allowed' }}</p>
            </article>
        @empty
            <x-empty-state title="No feedback submitted" message="Your feedback and moderation status will appear here." />
        @endforelse
        @if($feedback->total() > 1)
            <div data-ajax-pagination><x-admin.pagination :paginator="$feedback" /></div>
        @endif
    </section>
</div>
@endsection
