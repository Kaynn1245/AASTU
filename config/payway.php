<?php

return [
    'merchant_id' => env('PAYWAY_MERCHANT_ID'),
    'api_key'     => env('PAYWAY_API_KEY'),
    'env'         => env('PAYWAY_ENV', 'sandbox'),            // sandbox or production
    'vnd_per_usd' => (float) env('PAYWAY_VND_PER_USD', 25000), // how many VND equal 1 USD
    'lifetime'    => 10,                                       // QR valid for 10 minutes
];