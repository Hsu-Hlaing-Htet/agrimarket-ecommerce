<?php

namespace App\Http\Controllers;

use App\Services\AiAssistantKnowledge;
use App\Services\AiAssistantAvailability;
use App\Services\GeminiAssistant;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Lang;
use Throwable;

final class AiAssistantController extends Controller
{
    public function status(Request $request, GeminiAssistant $gemini, AiAssistantAvailability $availability): JsonResponse
    {
        return response()->json($availability->status($request, $gemini))
            ->header('Cache-Control', 'private, no-store');
    }

    public function message(Request $request, AiAssistantKnowledge $knowledge, GeminiAssistant $gemini, AiAssistantAvailability $availability): JsonResponse
    {
        $data = $request->validate([
            'message' => ['required', 'string', 'min:2', 'max:500'],
            'request_id' => ['required', 'uuid'],
            'history' => ['sometimes', 'array', 'max:6'],
            'history.*.role' => ['required', 'in:user,assistant'],
            'history.*.content' => ['required', 'string', 'max:800'],
        ]);
        $locale = preg_match('/[\x{1000}-\x{109F}]/u', $data['message']) || $knowledge->isMyanglish($data['message'])
            ? 'my' : app()->getLocale();
        $scope = $availability->scope($request);
        $key = 'agrimarket:assistant:request:'.hash('sha256', $scope.':'.$data['request_id']);
        $previous = Cache::get($key);
        if (is_array($previous)) {
            if (($previous['private'] ?? false) && ! $this->canReadOrders($request)) abort(403);
            return response()->json($previous)->header('Cache-Control', 'private, no-store');
        }
        if (! Cache::add($key, 'pending', 30)) {
            return response()->json(['error' => Lang::get('This request is already being processed.', [], $locale)], 409);
        }

        try {
            $result = $knowledge->resolve($request, trim($data['message']), $data['history'] ?? [], $locale);
            $localQuotaReached = false;
            if ($result['type'] === 'faq') {
                $facts = $result['facts'];
                if ($facts === []) {
                    $result = ['type' => 'fallback', 'reply' => Lang::get('Please contact support for help with this question.', [], $locale),
                        'links' => [['label' => Lang::get('Contact Support', [], $locale), 'url' => route('contact')]]];
                } else {
                    $cachedAnswer = $gemini->configured() ? $gemini->cachedAnswer($facts, $locale) : null;
                    if ($cachedAnswer !== null) {
                        $ai = ['state' => 'ok', 'reply' => $cachedAnswer];
                    } else {
                        $localQuotaReached = $availability->quotaReached($request);
                        if (! $localQuotaReached && $gemini->configured()) {
                            $availability->recordFaqCall($request);
                        }
                        $ai = $localQuotaReached ? ['state' => 'quota'] : $gemini->answer($facts, $locale);
                    }
                    $result['reply'] = $ai['state'] === 'ok' ? $ai['reply'] : Lang::get($facts[0]['answer'], [], $locale);
                    $result['source'] = $ai['state'] === 'ok' ? 'ai' : 'faq';
                    if ($ai['state'] === 'quota') $result['notice'] = Lang::get('AI usage limit reached. Showing approved FAQ guidance instead.', [], $locale);
                    elseif ($ai['state'] !== 'ok') $result['notice'] = Lang::get('AI is unavailable. Showing approved FAQ guidance instead.', [], $locale);
                    unset($result['facts']);
                }
            }
            $serviceStatus = $availability->status($request, $gemini);
            $result['available'] = $serviceStatus['available'];
            $result['reason'] = $serviceStatus['reason'];
            Cache::put($key, $result, now()->addMinutes(5));
            return response()->json($result)->header('Cache-Control', 'private, no-store');
        } catch (Throwable $exception) {
            Cache::forget($key);
            report($exception);
            return response()->json(['error' => Lang::get('The assistant could not answer right now. Please try again or contact support.', [], $locale),
                'contact_url' => route('contact')], 503)->header('Cache-Control', 'private, no-store');
        }
    }

    private function canReadOrders(Request $request): bool
    {
        $user = $request->user();
        return $user && $user->hasRole(User::ROLE_CUSTOMER)
            && $user->account_status === User::STATUS_ACTIVE && $user->hasVerifiedEmail();
    }
}
