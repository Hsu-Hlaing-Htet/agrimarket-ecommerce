@include('errors.page', [
    'error' => [
        'code' => 419,
        'title' => 'Your session has expired',
        'description' => 'For your security, this request is no longer active. Return to AgriMarket and try again from a fresh page.',
    ],
])
