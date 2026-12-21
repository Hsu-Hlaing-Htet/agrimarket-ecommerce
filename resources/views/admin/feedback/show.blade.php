@extends('layouts.admin', ['pageTitle' => 'Feedback Details', 'breadcrumbs' => ['Admin', 'Support', 'Customer Feedback', 'Details']])
@section('content')
<div class="admin-user-detail-page">
    <x-back-button :href="route('admin.feedback.index')" />
    <x-admin.page-heading title="{{ __('Feedback Details') }}"><div data-feedback-visibility-actions><x-feedback.moderation-actions :feedback="$feedback" /></div></x-admin.page-heading>
    <x-form-errors />
    <article class="admin-card admin-user-detail-card">
        <section class="admin-user-section">
            <h2>{{ $feedback->customer->full_name }}</h2>
            <dl class="admin-user-details">
                <div><dt>{{ __('Rating') }}</dt><dd><x-feedback.rating :value="$feedback->rating" /></dd></div>
                <div><dt>{{ __('Status') }}</dt><dd data-feedback-visibility-badge><x-feedback.visibility-badge :feedback="$feedback" /></dd></div>
                <div><dt>{{ __('Public Consent') }}</dt><dd>{{ $feedback->public_consent ? 'Yes' : 'No — not eligible for public display' }}</dd></div>
                <div><dt>{{ __('Submitted At') }}</dt><dd>{{ $feedback->created_at->format('d M Y, H:i') }}</dd></div>
                <div><dt>{{ __('Reviewed By') }}</dt><dd>{{ $feedback->moderator?->full_name ?? '—' }}</dd></div>
                <div><dt>{{ __('Reviewed At') }}</dt><dd>{{ $feedback->moderated_at?->format('d M Y, H:i') ?? '—' }}</dd></div>
                <div class="admin-user-details__wide"><dt>{{ __('Feedback') }}</dt><dd class="whitespace-pre-line break-words">{{ $feedback->message }}</dd></div>
            </dl>
        </section>
    </article>
</div>
@endsection
