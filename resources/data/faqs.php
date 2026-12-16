<?php

// Public FAQ copy follows AGENTS.md. Keep platform guidance separate from product reviews.
return [
    'general' => [
        'label' => 'General',
        'questions' => [
            ['question' => 'What is AgriMarket?', 'answer' => 'AgriMarket connects customers with local crop farmers. Browse agricultural products, compare listings, and buy directly from a farmer through the marketplace.'],
            ['question' => 'How does a checkout work?', 'answer' => 'One farmer means one checkout, one order, one payment, and one delivery. Items from different farmers stay in separate cart groups and must be checked out separately.'],
            ['question' => 'Which currency and units does AgriMarket use?', 'answer' => 'Prices are in Myanmar Kyat (MMK), and product quantities are in kilograms (kg). The minimum purchase and quantity step are 0.25 kg.'],
        ],
    ],
    'customers' => [
        'label' => 'Customers',
        'questions' => [
            ['question' => 'Do I need an account to order?', 'answer' => 'You can browse without signing in. To check out, use an active Customer account with a verified email address and a registered delivery address in a supported Yangon township.'],
            ['question' => 'Does adding an item to my cart reserve stock?', 'answer' => 'No. Cart items do not reserve stock. Availability, quantities, prices, the delivery fee, and your registered address are checked again at checkout.'],
            ['question' => 'Where can I see my order progress?', 'answer' => 'Open Orders from your profile menu and select an order. Order Details shows its actual status, payment information, and delivery progress.'],
        ],
    ],
    'farmers' => [
        'label' => 'Farmers',
        'questions' => [
            ['question' => 'How do I register as a farmer?', 'answer' => 'Choose Farmer during registration and provide your personal details, farm information, and verification documents. Your application is reviewed by an Admin.'],
            ['question' => 'Which verification document is required?', 'answer' => 'Provide your NRC details and one PDF containing both the front and back of your NRC, up to 5 MB. A farm photo is optional. Verification documents are private and available only to authorized users.'],
            ['question' => 'Can I sell immediately after registration?', 'answer' => 'Selling requires an active Farmer account, an approved latest KYC application, and selling permission. Registration alone does not enable selling.'],
            ['question' => 'How do I prepare an accepted order?', 'answer' => 'Accept an eligible pending order to complete its payment and stock checks and begin Preparing. When the products are ready for collection, choose Ready. Admin then assigns an eligible delivery agent.'],
        ],
    ],
    'payment' => [
        'label' => 'Payment',
        'questions' => [
            ['question' => 'Which payment methods are supported?', 'answer' => 'Choose Cash on Delivery (COD) or Mock Online Payment at checkout. Mock Online Payment is a simulation and does not charge a real bank account or card.'],
            ['question' => 'When is payment completed?', 'answer' => 'Mock Online Payment is processed when the farmer accepts your order. COD stays unpaid until successful delivery, when the delivery agent collects the full cash amount after you accept the goods.'],
            ['question' => 'What is included in my total?', 'answer' => 'The total is the product subtotal plus the delivery fee shown at checkout. Each product line is calculated from its price per kilogram and quantity, rounded to whole MMK.'],
        ],
    ],
    'delivery' => [
        'label' => 'Delivery',
        'questions' => [
            ['question' => 'Which areas support delivery?', 'answer' => 'Supported Yangon townships are Hlaing, Kamayut, Sanchaung, Bahan, Yankin, Mayangone, Insein, Tamwe, Thingangyun, and South Okkalapa. Checkout validates your registered delivery township.'],
            ['question' => 'Which address will my order use?', 'answer' => 'Checkout uses your registered delivery address. The order keeps a snapshot of that address, so later profile edits do not change an existing order’s destination.'],
            ['question' => 'What happens after the farmer marks my order Ready?', 'answer' => 'Admin offers the delivery to an eligible agent. After accepting, the agent confirms pickup, starts delivery, and marks the order Delivered after successful completion.'],
            ['question' => 'How is delivery progress shown?', 'answer' => 'Your Order Details page shows recorded delivery stages and available timestamps, from the farmer preparing your order through pickup, In Transit, and Delivered.'],
        ],
    ],
];
