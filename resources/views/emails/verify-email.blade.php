<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Verify your AgriMarket email') }}</title>
</head>
<body style="margin:0;padding:24px;background:#f5f8f3;color:#19392b;font-family:Arial,Helvetica,sans-serif;">
    <div style="max-width:560px;margin:0 auto;padding:32px;background:#ffffff;border:1px solid #e1e7de;border-radius:16px;">
        <p style="margin:0 0 24px;color:#216b3d;font-size:20px;font-weight:700;">AgriMarket</p>
        <h1 style="margin:0 0 16px;font-size:26px;line-height:1.25;">{{ __('Verify your email address') }}</h1>
        <p style="margin:0 0 12px;line-height:1.6;">{{ __('Hello :name,', ['name' => $user->first_name]) }}</p>
        <p style="margin:0 0 24px;line-height:1.6;">{{ __('Please verify the email address for your AgriMarket account. This link expires in 60 minutes.') }}</p>
        <p style="margin:0 0 24px;">
            <a href="{{ $verificationUrl }}" style="display:inline-block;padding:13px 20px;border-radius:10px;background:#216b3d;color:#ffffff;text-decoration:none;font-weight:700;">{{ __('Verify Email Address') }}</a>
        </p>
        <p style="margin:0 0 12px;line-height:1.6;">{{ __('If the button does not work, open this link:') }}</p>
        <p style="margin:0 0 24px;overflow-wrap:anywhere;line-height:1.5;"><a href="{{ $verificationUrl }}" style="color:#216b3d;">{{ $verificationUrl }}</a></p>
        <p style="margin:0;color:#647067;line-height:1.6;">{{ __('If you did not request this email, you can ignore it.') }}</p>
    </div>
</body>
</html>
