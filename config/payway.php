<?php

return [
    'api_url'     => env('ABA_PAYWAY_API_URL', env('PAYWAY_API_URL')),
    'merchant_id' => env('ABA_PAYWAY_MERCHANT_ID', env('PAYWAY_MERCHANT_ID')),
    'api_key'     => env('ABA_PAYWAY_API_KEY', env('PAYWAY_API_KEY')),
    'env'         => env('PAYWAY_ENV', 'sandbox'),            // sandbox or production
    'vnd_per_usd' => (float) env('PAYWAY_VND_PER_USD', 25000), // how many VND equal 1 USD
    'lifetime'    => (int) env('PAYWAY_LIFETIME', 10),         // QR valid for 10 minutes
];