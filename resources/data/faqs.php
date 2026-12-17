<?php

// Public FAQ copy follows AGENTS.md. Keep platform guidance separate from product reviews.
return [
    'general' => [
        'label' => 'General',
        'questions' => [
            ['question' => 'What is AgriMarket?', 'answer' => 'AgriMarket connects customers with local crop farmers. Browse agricultural products, compare listings, and buy directly from a farmer through the marketplace.'],
            ['question' => 'Can I buy from more than one farmer at a time?', 'answer' => 'You can add crops from different farmers to your cart, but each farmer has a separate checkout, order, payment, and delivery.'],
            ['question' => 'Which currency and units does AgriMarket use?', 'answer' => 'Prices are in Myanmar Kyat (MMK), and product quantities are in kilograms (kg). The minimum purchase and quantity step are 0.25 kg.'],
        ],
    ],
    'customers' => [
        'label' => 'Customers',
        'questions' => [
            ['question' => 'Do I need an account to order?', 'answer' => 'You can browse without signing in. To place an order, sign in to an active customer account, verify your email, and provide a delivery address in a supported Yangon township.'],
            ['question' => 'Does adding an item to my cart reserve stock?', 'answer' => 'No. Cart items do not reserve stock. Availability, quantities, prices, the delivery fee, and your registered address are checked again at checkout.'],
            ['question' => 'Where can I see my order progress?', 'answer' => 'Open Orders from your profile menu and select an order. Order Details shows its actual status, payment information, and delivery progress.'],
        ],
    ],
    'farmers' => [
        'label' => 'Farmers',
        'questions' => [
            ['question' => 'How do I register as a farmer?', 'answer' => 'Choose Farmer when registering, then provide your personal details, farm information, and verification documents. Your application is reviewed before you can sell.'],
            ['question' => 'Which verification document is required?', 'answer' => 'Provide your NRC details and one PDF containing both the front and back of your NRC, up to 5 MB. A farm photo is optional. Verification documents are private and available only to authorized users.'],
            ['question' => 'Can I sell immediately after registration?', 'answer' => 'Not yet. Your latest verification application must be approved, your account must be active, and selling must be enabled.'],
            ['question' => 'What happens when I accept an order?', 'answer' => 'An accepted order moves to Preparing after its payment and stock checks. When the crops are ready for collection, choose Ready so a delivery agent can be assigned.'],
        ],
    ],
    'payments' => [
        'label' => 'Payments',
        'questions' => [
            ['question' => 'How can I pay?', 'answer' => 'Choose Cash on Delivery (COD) or Online Payment at checkout. Online Payment is simulated and does not charge a real bank account or card.'],
            ['question' => 'When do I pay?', 'answer' => 'Online Payment is simulated when the farmer accepts your order. For Cash on Delivery (COD), pay the full amount after you accept the goods at delivery.'],
            ['question' => 'What is included in my total?', 'answer' => 'The total is the product subtotal plus the delivery fee shown at checkout. Each product line is calculated from its price per kilogram and quantity, rounded to whole MMK.'],
        ],
    ],
    'delivery' => [
        'label' => 'Delivery',
        'questions' => [
            ['question' => 'Which areas support delivery?', 'answer' => 'Supported Yangon townships are Hlaing, Kamayut, Sanchaung, Bahan, Yankin, Mayangone, Insein, Tamwe, Thingangyun, and South Okkalapa. Checkout validates your registered delivery township.'],
            ['question' => 'Which address will my order use?', 'answer' => 'Checkout uses your registered delivery address. The order keeps a snapshot of that address, so later profile edits do not change an existing order’s destination.'],
            ['question' => 'What happens after my order is Ready?', 'answer' => 'A delivery agent is offered the order. After accepting, the agent collects it from the farmer, starts delivery, and completes the order after a successful handover.'],
            ['question' => 'How is delivery progress shown?', 'answer' => 'Your Order Details page shows recorded delivery stages and available timestamps, from the farmer preparing your order through pickup, In Transit, and Delivered.'],
        ],
    ],
];
