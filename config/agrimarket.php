<?php

return [
    'seed_demo_users' => env('AGRIMARKET_SEED_DEMO_USERS', false),
    'demo_allow_weak_passwords' => env('AGRIMARKET_DEMO_ALLOW_WEAK_PASSWORDS', false),
    'demo_users' => [
        'admin' => [
            'first_name' => env('AGRIMARKET_DEMO_ADMIN_FIRST_NAME'),
            'last_name' => env('AGRIMARKET_DEMO_ADMIN_LAST_NAME'),
            'email' => env('AGRIMARKET_DEMO_ADMIN_EMAIL') ?: 'admin@agrimarket.test',
            'phone' => env('AGRIMARKET_DEMO_ADMIN_PHONE'),
            'password' => env('AGRIMARKET_DEMO_ADMIN_PASSWORD'),
        ],
        'customer' => [
            'first_name' => env('AGRIMARKET_DEMO_CUSTOMER_FIRST_NAME'),
            'last_name' => env('AGRIMARKET_DEMO_CUSTOMER_LAST_NAME'),
            'email' => env('AGRIMARKET_DEMO_CUSTOMER_EMAIL') ?: 'customer@agrimarket.test',
            'phone' => env('AGRIMARKET_DEMO_CUSTOMER_PHONE'),
            'address' => env('AGRIMARKET_DEMO_CUSTOMER_ADDRESS'),
            'township' => env('AGRIMARKET_DEMO_CUSTOMER_TOWNSHIP'),
            'password' => env('AGRIMARKET_DEMO_CUSTOMER_PASSWORD'),
        ],
        'farmer' => [
            'first_name' => env('AGRIMARKET_DEMO_FARMER_FIRST_NAME'),
            'last_name' => env('AGRIMARKET_DEMO_FARMER_LAST_NAME'),
            'email' => env('AGRIMARKET_DEMO_FARMER_EMAIL') ?: 'farmer@agrimarket.test',
            'phone' => env('AGRIMARKET_DEMO_FARMER_PHONE'),
            'address' => env('AGRIMARKET_DEMO_FARMER_ADDRESS'),
            'township' => env('AGRIMARKET_DEMO_FARMER_TOWNSHIP'),
            'password' => env('AGRIMARKET_DEMO_FARMER_PASSWORD'),
        ],
        'delivery_agent' => [
            'first_name' => env('AGRIMARKET_DEMO_AGENT_FIRST_NAME'),
            'last_name' => env('AGRIMARKET_DEMO_AGENT_LAST_NAME'),
            'email' => env('AGRIMARKET_DEMO_AGENT_EMAIL') ?: 'delivery-agent@agrimarket.test',
            'phone' => env('AGRIMARKET_DEMO_AGENT_PHONE'),
            'password' => env('AGRIMARKET_DEMO_AGENT_PASSWORD'),
        ],
    ],
];
