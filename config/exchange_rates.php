<?php

return [
    'currencies' => ['USD', 'EUR', 'SGD'],
    'base_currency' => 'IDR',
    'provider' => env('EXCHANGE_RATE_PROVIDER', 'frankfurter'),
    'api_url' => env('EXCHANGE_RATE_API_URL', 'https://api.frankfurter.dev/v2'),
    'timeout' => (int) env('EXCHANGE_RATE_TIMEOUT', 10),
];
