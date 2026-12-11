@include('errors.page', [
    'error' => [
        'code' => 403,
        'title' => 'This space is reserved',
        'description' => 'Your account does not have permission to open this part of AgriMarket. Return to your own portal or continue browsing.',
    ],
])
