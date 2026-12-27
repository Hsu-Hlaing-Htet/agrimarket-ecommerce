@props(['aiServiceAvailable' => null])

@php
    $assistantStatus = app(\App\Services\AiAssistantAvailability::class)
        ->status(request(), app(\App\Services\GeminiAssistant::class));
    if ($aiServiceAvailable !== null) {
        $assistantStatus = ['available' => $aiServiceAvailable === true,
            'reason' => $aiServiceAvailable === true ? 'ready' : 'provider_unavailable'];
    }
    $launcherOnline = $assistantStatus['available'];
    $launcherLabel = __($launcherOnline ? 'Online' : ($assistantStatus['reason'] === 'local_limit' ? 'Limit reached' : 'Offline'));
    $suggestedPrompts = auth()->user()?->hasRole(\App\Models\User::ROLE_CUSTOMER)
        ? ['How can I check my orders?', 'What products are available?', 'How does delivery work?']
        : ['How do I shop?', 'What products are available?', 'How can I become a farmer?'];
@endphp

<div class="ai-chat" data-ai-chat data-ai-chat-reason="{{ $assistantStatus['reason'] }}" data-ai-chat-session="{{ hash_hmac('sha256', session()->getId(), config('app.key')) }}" data-ai-chat-logout-url="{{ route('logout') }}" data-ai-chat-status-url="{{ route('assistant.status', [], false) }}" data-ai-chat-message-url="{{ route('assistant.message', [], false) }}" data-ai-chat-contact-url="{{ route('contact') }}">
    <button type="button" class="ai-chat__launcher" aria-label="{{ __('Open AgriMarket Assistant') }} — {{ $launcherLabel }}" aria-expanded="false" aria-controls="agrimarket-ai-chat-panel" data-ai-chat-open>
        <span class="ai-chat__launcher-avatar" aria-hidden="true">
            <img src="{{ asset('images/brand/logo.png') }}" alt="" width="54" height="28">
        </span>
        <span class="ai-chat__launcher-text">
            <span class="ai-chat__launcher-label">{{ __('Ask AgriMarket') }}</span>
            <span class="ai-chat__launcher-status">
                <span class="ai-chat__status-dot {{ $launcherOnline ? 'ai-chat__status-dot--online' : 'ai-chat__status-dot--offline' }}" aria-hidden="true"></span>
                <span class="ai-chat__status-text">{{ $launcherLabel }}</span>
            </span>
        </span>
    </button>

    <section class="ai-chat__panel" id="agrimarket-ai-chat-panel" role="dialog" aria-modal="false" aria-labelledby="agrimarket-ai-chat-title" hidden data-ai-chat-panel>
        <header class="ai-chat__header">
            <span class="ai-chat__brand" aria-hidden="true"><img src="{{ asset('images/brand/logo.png') }}" alt="" width="44" height="23"></span>
            <span class="ai-chat__heading">
                <strong id="agrimarket-ai-chat-title">{{ __('AgriMarket Assistant') }}</strong>
                <small>{{ __('AgriMarket guidance') }}</small>
            </span>
            <span class="ai-chat__header-actions">
                <button type="button" class="ai-chat__icon-button" aria-label="{{ __('Reset chat') }}" title="{{ __('Reset chat') }}" data-ai-chat-reset><x-admin.icon name="refresh" size="17" /></button>
                <button type="button" class="ai-chat__icon-button" aria-label="{{ __('Minimize chat') }}" title="{{ __('Minimize chat') }}" data-ai-chat-minimize><x-admin.icon name="minus" size="17" /></button>
                <button type="button" class="ai-chat__icon-button" aria-label="{{ __('Close chat') }}" title="{{ __('Close chat') }}" data-ai-chat-close><x-admin.icon name="close" size="17" /></button>
            </span>
        </header>

        <div class="ai-chat__body" data-ai-chat-body>
            <div class="ai-chat__welcome" data-ai-chat-welcome>
                <span class="ai-chat__welcome-icon" aria-hidden="true"><img src="{{ asset('images/brand/logo.png') }}" alt="" width="66" height="35"></span>
                <h2>{{ __('How can we help you grow?') }}</h2>
                <p>{{ __('Ask about local crops, shopping, delivery, or your orders. Please do not share private documents or passwords.') }}</p>
            </div>
            <div class="ai-chat__messages" role="log" aria-live="polite" aria-label="{{ __('Chat messages') }}" data-ai-chat-messages></div>
            <div class="ai-chat__loading" role="status" hidden data-ai-chat-loading><span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span><span class="sr-only">{{ __('Waiting for a reply') }}</span></div>
        </div>

        <div class="ai-chat__footer">
            <div class="ai-chat__suggestions" aria-label="{{ __('Suggested prompts') }}">
                @foreach ($suggestedPrompts as $prompt)
                    <button type="button" data-ai-chat-prompt="{{ __($prompt) }}">{{ __($prompt) }}</button>
                @endforeach
            </div>
            <div class="ai-chat__composer" data-ai-chat-composer>
                <label class="sr-only" for="agrimarket-ai-chat-message">{{ __('Your message') }}</label>
                <textarea id="agrimarket-ai-chat-message" rows="1" maxlength="500" placeholder="{{ __('Ask a question...') }}" data-ai-chat-input></textarea>
                <button type="button" aria-label="{{ __('Send message') }}" title="{{ __('Send message') }}" data-ai-chat-send><x-admin.icon name="send" size="19" /></button>
            </div>
            <p class="ai-chat__status" role="status" aria-live="polite" data-ai-chat-status>{{ __($launcherOnline ? 'Ask an AgriMarket question.' : ($assistantStatus['reason'] === 'local_limit' ? 'AI usage limit reached. Showing approved FAQ guidance instead.' : 'AI service is unavailable. Contact Support for help.')) }} @unless ($launcherOnline)<a href="{{ route('contact') }}">{{ __('Contact Support') }}</a>@endunless</p>
        </div>
    </section>
    <template data-ai-chat-image-fallback><x-products.image-unavailable class="ai-chat__product-fallback" /></template>
</div>
