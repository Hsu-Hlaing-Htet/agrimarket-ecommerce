<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\EmailVerificationDelivery;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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

    public function verify(Request $request, int $id, string $hash): RedirectResponse|Response
    {
        if (! $request->hasValidSignature()) {
            $expires = $request->query('expires');
            $expired = is_string($expires) && ctype_digit($expires) && (int) $expires < now()->timestamp;
            $user = $request->user();

            return response()->view('auth.verification-result', [
                'success' => false,
                'heading' => $expired ? 'Verification link expired' : 'Invalid verification link',
                'description' => $expired
                    ? 'This verification link has expired. Request a new one from your account.'
                    : 'This verification link is invalid. Request a new one from your account.',
                'continueUrl' => $user
                    ? route($user->hasVerifiedEmail() ? $this->portalRoute($request) : 'verification.notice')
                    : route('login'),
                'actionLabel' => $user ? ($user->hasVerifiedEmail() ? 'Continue' : 'Request a New Link') : 'Continue to Sign In',
            ], 403);
        }

        if (! $request->user()) {
            return redirect()->guest(route('login'));
        }

        $user = $request->user();

        if ((int) $user->getKey() !== $id || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return response()->view('auth.verification-result', [
                'success' => false,
                'heading' => 'Invalid verification link',
                'description' => 'This verification link does not match your account.',
                'continueUrl' => route($user->hasVerifiedEmail() ? $this->portalRoute($request) : 'verification.notice'),
                'actionLabel' => $user->hasVerifiedEmail() ? 'Continue' : 'Request a New Link',
            ], 403);
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        if (! $user->hasVerifiedEmail()) {
            throw new AccessDeniedHttpException;
        }

        if (! in_array($user->role, ['CUSTOMER', 'FARMER'], true)) {
            return redirect()->intended(route($this->portalRoute($request)))->with('status', 'email-verified');
        }

        $request->session()->flash('email_verification_completed', true);

        return redirect()->route('verification.result');
    }

    public function result(Request $request): View|RedirectResponse
    {
        if (! $request->session()->pull('email_verification_completed', false)) {
            return redirect()->route($request->user()
                ? ($request->user()->hasVerifiedEmail() ? $this->portalRoute($request) : 'verification.notice')
                : 'login');
        }

        return view('auth.verification-result', [
            'success' => true,
            'heading' => 'Email Verified Successfully',
            'description' => 'Your email address has been verified.',
            'continueUrl' => $request->user() ? route($this->portalRoute($request)) : route('login'),
            'actionLabel' => $request->user() ? 'Continue' : 'Continue to Sign In',
        ]);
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
