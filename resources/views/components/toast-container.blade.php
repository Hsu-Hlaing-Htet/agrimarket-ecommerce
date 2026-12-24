@php
    $toastDefaults = config('toasts.variants');
    $notifications = [];
    $statusMessages = [
        'signed-out' => ['variant' => 'info', 'title' => 'Signed out', 'message' => 'You have signed out.'],
        'account-created' => ['variant' => 'success', 'title' => 'Account created', 'message' => 'Check your inbox and verify your email address.'],
        'email-verified' => ['variant' => 'success', 'title' => 'Email verified', 'message' => 'Your email address is verified.'],
        'email-changed' => ['variant' => 'warning', 'title' => 'Verify your new email', 'message' => 'Verify your new email address to continue.'],
        'email-unchanged' => ['variant' => 'info', 'title' => 'Email unchanged', 'message' => 'Your email address is already up to date.'],
        'password-changed' => ['variant' => 'success', 'title' => 'Password changed', 'message' => 'Your new password was saved.'],
        'profile-updated' => ['variant' => 'success', 'title' => 'Profile updated', 'message' => 'Your account details were saved.'],
        'verification-link-sent' => ['variant' => 'success', 'title' => 'Verification link sent', 'message' => 'Check your email for the verification link.'],
        'Category created.' => ['variant' => 'success', 'title' => 'Category created', 'message' => 'The new category was saved.'],
        'Category updated.' => ['variant' => 'success', 'title' => 'Category updated', 'message' => 'Your category changes were saved.'],
        'user-banned' => ['variant' => 'warning', 'title' => 'Account banned', 'message' => 'Account access has been blocked.'],
        'user-unbanned' => ['variant' => 'success', 'title' => 'Account unbanned', 'message' => 'Account access has been restored.'],
        'user-deactivated' => ['variant' => 'warning', 'title' => 'Account deactivated', 'message' => 'The account was deactivated and can be reactivated later.'],
        'user-reactivated' => ['variant' => 'success', 'title' => 'Account reactivated', 'message' => 'The account can access its protected portal again.'],
        'delivery-agent-created' => ['variant' => 'success', 'title' => 'Delivery Agent created', 'message' => 'Password setup and email verification links were sent.'],
        'delivery-agent-created-notification-failed' => ['variant' => 'warning', 'title' => 'Delivery Agent created', 'message' => 'The account was saved, but one or more setup emails could not be sent. Check mail delivery and use the existing password-reset and verification flows.'],
        'delivery-agent-updated' => ['variant' => 'success', 'title' => 'Delivery Agent updated', 'message' => 'The agent account changes were saved.'],
        'delivery-agent-email-updated' => ['variant' => 'warning', 'title' => 'Email updated', 'message' => 'The agent must verify the new email address.'],
        'delivery-agent-email-updated-notification-failed' => ['variant' => 'warning', 'title' => 'Email updated', 'message' => 'The new email is saved but its verification message could not be sent. Check mail delivery and use the existing verification flow.'],
        'Password updated. You can sign in now.' => ['variant' => 'success', 'title' => 'Password updated', 'message' => 'You can now sign in with your new password.'],
        'If an account matches that email, a password reset link has been sent.' => ['variant' => 'info', 'title' => 'Password reset request received', 'message' => 'If an account matches that email, a password reset link has been sent.'],
    ];

    $status = session('status');

    if (is_string($status) && trim($status) !== '') {
        $notifications[] = $statusMessages[$status] ?? [
            'variant' => 'info',
            'title' => $toastDefaults['info']['title'],
            'message' => $status,
        ];
    }

    foreach ([
        'success' => ['variant' => 'success'],
        'error' => ['variant' => 'error'],
        'warning' => ['variant' => 'warning'],
        'info' => ['variant' => 'info'],
    ] as $sessionKey => $notificationDefaults) {
        $message = session($sessionKey);

        if (is_string($message) && trim($message) !== '') {
            $notifications[] = array_merge($notificationDefaults, [
                'title' => $toastDefaults[$notificationDefaults['variant']]['title'],
                'message' => $message,
            ]);
        }
    }

    $uniqueNotifications = [];
    $seenNotifications = [];

    foreach ($notifications as $notification) {
        $fingerprint = hash('sha256', $notification['variant']."\0".$notification['title']."\0".$notification['message']);

        if (isset($seenNotifications[$fingerprint])) {
            continue;
        }

        $seenNotifications[$fingerprint] = true;
        $notification['message'] = \Illuminate\Support\Str::limit($notification['message'], 320);
        $uniqueNotifications[] = $notification;
    }
@endphp

<div class="toast-stack" data-toast-container data-toast-defaults='@json($toastDefaults)' aria-label="{{ __('Notifications') }}">
    @foreach ($uniqueNotifications as $notification)
        <x-toast
            :variant="$notification['variant']"
            :title="$notification['title']"
            :message="$notification['message']"
        />
    @endforeach
</div>

@foreach (array_keys($toastDefaults) as $variant)
    <template data-toast-icon-template="{{ $variant }}"><x-toast-icon :variant="$variant" /></template>
@endforeach
