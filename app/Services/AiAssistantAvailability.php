<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class AiAssistantAvailability
{
    public const GLOBAL_DAILY_LIMIT = 20;
    public const VISITOR_DAILY_LIMIT = 10;
    public const GLOBAL_QUOTA_KEY = 'agrimarket:assistant:global:daily';

    public function scope(Request $request): string
    {
        return $request->user()?->id ? 'user:'.$request->user()->id : 'guest:'.$request->ip();
    }

    public function visitorQuotaKey(Request $request): string
    {
        return 'agrimarket:assistant:daily:'.hash('sha256', $this->scope($request));
    }

    public function quotaReached(Request $request): bool
    {
        return RateLimiter::tooManyAttempts($this->visitorQuotaKey($request), self::VISITOR_DAILY_LIMIT)
            || RateLimiter::tooManyAttempts(self::GLOBAL_QUOTA_KEY, self::GLOBAL_DAILY_LIMIT);
    }

    public function recordFaqCall(Request $request): void
    {
        RateLimiter::hit($this->visitorQuotaKey($request), 86400);
        RateLimiter::hit(self::GLOBAL_QUOTA_KEY, 86400);
    }

    public function available(Request $request, GeminiAssistant $gemini): bool
    {
        return $this->status($request, $gemini)['available'];
    }

    public function status(Request $request, GeminiAssistant $gemini): array
    {
        if (! $gemini->configured()) return ['available' => false, 'reason' => 'not_configured'];
        if ($this->quotaReached($request)) return ['available' => false, 'reason' => 'local_limit'];

        return $gemini->availability();
    }
}
