<?php

return [

    // Times are stored in UTC and shown to people in the shop's time zone.
    'display_timezone' => env('MOZA_DISPLAY_TIMEZONE', 'Asia/Beirut'),

    // Shipping rule shown on the cart and charged at checkout.
    'shipping' => [
        'flat_rate' => (float) env('MOZA_SHIPPING_FLAT_RATE', 5.99),
        'free_threshold' => (float) env('MOZA_FREE_SHIPPING_THRESHOLD', 50),
    ],

    // Admin account created by AdminUserSeeder. Outside the local environment
    // MOZA_ADMIN_PASSWORD must be set, or the seeder refuses to run.
    'admin' => [
        'name' => env('MOZA_ADMIN_NAME', 'Moza Admin'),
        'email' => env('MOZA_ADMIN_EMAIL', 'admin@mozacandles.com'),
        'password' => env('MOZA_ADMIN_PASSWORD'),
    ],

];
