<?php

// Fictional UI fixtures. Loaded only by an explicitly requested local preview.
if (! app()->environment('local')) {
    return [];
}

$comments = [
    'Sample feedback: finding crop products and comparing prices was straightforward.',
    'Sample feedback: the separate farmer cart groups made the order breakdown easy to read.',
    'Sample feedback: clear kilogram quantities helped me choose what I needed.',
    'Sample feedback: the order summary made the product subtotal and delivery fee clear.',
    'Sample feedback: it was convenient to view the progress of an order in one place.',
    'Sample feedback: the product information was easy to follow on my phone.',
    'Sample feedback: browsing local crop listings felt simple and organized.',
    'Sample feedback: seeing the farmer information alongside the products was helpful.',
    'Sample feedback: the layout made it easy to compare product prices per kilogram.',
    'Sample feedback: the order details kept my purchase information together.',
    'Sample feedback: the shopping pages were comfortable to read on a smaller screen.',
    'Sample feedback: clear labels helped me understand the ordering process.',
];

return array_map(fn ($comment, $index) => [
    'name' => 'Sample Customer '.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
    'label' => 'Customer',
    'comment' => $comment,
    'avatar_url' => null,
    'rating' => $index % 3 === 0 ? null : 4 + ($index % 2),
    'sample' => true,
], $comments, array_keys($comments));
