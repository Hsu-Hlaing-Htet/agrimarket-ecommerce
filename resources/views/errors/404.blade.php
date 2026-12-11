@include('errors.page', [
    'error' => [
        'code' => 404,
        'title' => 'We could not find that page',
        'description' => 'This address does not match an available AgriMarket page. It may have moved, or the feature may not be available yet.',
    ],
])
