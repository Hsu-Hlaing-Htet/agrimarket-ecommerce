<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\EmailVerificationDelivery;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route($this->portalRoute($request));
        }

        return view('auth.verify-email', [
            'user' => $request->user(),
            'resendAfter' => EmailVerificationDelivery::remainingSeconds($request->user()),
        ]);
    }

    public function verify(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = $request->user();

        if ((int) $user->getKey() !== $id || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            throw new AccessDeniedHttpException;
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->intended(route($this->portalRoute($request)))->with('status', 'email-verified');
    }

    public function resend(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route($this->portalRoute($request));
        }

        $remaining = EmailVerificationDelivery::remainingSeconds($request->user());
        if ($remaining > 0) {
            return back()->withErrors(['resend' => __('Please wait :seconds seconds before requesting another email.', ['seconds' => $remaining])]);
        }

        try {
            EmailVerificationDelivery::send($request->user());
        } catch (TransportExceptionInterface $error) {
            report($error);

            return back()->withErrors(['resend' => __('The verification email could not be sent. Please try again later.')]);
        }

        return back()->with('status', 'verification-link-sent');
    }

    private function portalRoute(Request $request): string
    {
        return match ($request->user()->role) {
            'CUSTOMER' => 'portal.customer',
            'FARMER' => 'portal.farmer',
            'ADMIN' => 'portal.admin',
            'DELIVERY_AGENT' => 'portal.delivery-agent',
        };
    }
}
