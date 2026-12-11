@include('errors.page', [
    'error' => [
        'code' => 500,
        'title' => 'Something went wrong',
        'description' => 'AgriMarket could not complete this request. Please try again in a moment.',
    ],
])
