<?php

return [
    'price_cents' => (int) env('COACHING_PRICE_CENTS', 14900),
    'currency' => env('COACHING_CURRENCY', 'eur'),
    'offer_name' => env('COACHING_OFFER_NAME', 'Programme de coaching'),

    'call_hours' => ['start' => '09:00', 'end' => '18:00', 'step_minutes' => 30],
    'booking_days_ahead' => 21,

    'contact' => [
        'phone' => env('COACH_PHONE', '06 00 00 00 00'),
        'email' => env('COACH_EMAIL', 'contact@coaching.test'),
    ],

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@coaching.test'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'stripe' => [
        'key' => env('STRIPE_KEY'),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],
];
