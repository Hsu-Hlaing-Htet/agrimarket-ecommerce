@extends('layouts.admin', ['pageTitle' => 'Inquiry Details', 'breadcrumbs' => ['Admin', 'Support', 'Contact Inquiries', 'Inquiry Details']])

@section('content')
<div class="admin-user-detail-page">
    <x-back-button :href="route('admin.contact-inquiries.index', $listQuery)" />
    <x-admin.page-heading title="Inquiry Details" />
    <article class="admin-card admin-user-detail-card">
        <section class="admin-user-section">
            <h2>{{ __('Sender Information') }}</h2>
            <dl class="admin-user-details">
                <div><dt>{{ __('Full Name') }}</dt><dd>{{ $inquiry->name }}</dd></div>
                <div><dt>{{ __('Email Address') }}</dt><dd class="break-all">{{ $inquiry->email }}</dd></div>
                <div><dt>{{ __('Phone Number') }}</dt><dd>{{ $inquiry->phone }}</dd></div>
                <div><dt>{{ __('Status') }}</dt><dd><x-admin.status-badge :status="$inquiry->read_at ? 'READ' : 'PENDING'" :label="$inquiry->read_at ? 'Read' : 'Unread'" /></dd></div>
                <div><dt>{{ __('Submitted Date') }}</dt><dd><time datetime="{{ $inquiry->created_at->toAtomString() }}">{{ $inquiry->created_at->format('d M Y, H:i') }}</time></dd></div>
                @if($inquiry->read_at)<div><dt>{{ __('Read At') }}</dt><dd><time datetime="{{ $inquiry->read_at->toAtomString() }}">{{ $inquiry->read_at->format('d M Y, H:i') }}</time></dd></div>@endif
            </dl>
        </section>
        <section class="admin-user-section">
            <h2>{{ __('Subject') }}</h2>
            <p class="break-words">{{ $inquiry->subject }}</p>
            <h2>{{ __('Message') }}</h2>
            <p class="whitespace-pre-wrap break-words">{{ $inquiry->message }}</p>
        </section>
    </article>
</div>
@endsection
