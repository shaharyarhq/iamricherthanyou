<?php

return [
    'polar' => [
        'access_token' => env('POLAR_ACCESS_TOKEN'),
        'webhook_secret' => env('POLAR_WEBHOOK_SECRET'),
        'product_id' => env('POLAR_PRODUCT_ID'),
        'server' => env('POLAR_SERVER', 'sandbox'),
    ]
];
