@include('errors.page', [
    'error' => [
        'code' => 429,
        'title' => 'Please take a short pause',
        'description' => 'AgriMarket has received too many requests in a short time. Wait a moment before trying again.',
    ],
])
