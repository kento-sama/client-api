<?php

return [
    'base_url' => rtrim((string) env('CENTRAL_AUTH_API_URL', 'http://127.0.0.1:8000/api/v1'), '/'),
    'client_id' => env('CENTRAL_AUTH_CLIENT_ID'),
    'client_secret' => env('CENTRAL_AUTH_CLIENT_SECRET'),
    'connect_timeout' => (int) env('CENTRAL_AUTH_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('CENTRAL_AUTH_TIMEOUT', 15),
    'verify_tls' => env('CENTRAL_AUTH_VERIFY_TLS', true),
    'rate_limits' => [
        'auth_per_minute' => (int) env('CENTRAL_AUTH_AUTH_RATE_LIMIT', 10),
        'api_per_minute' => (int) env('CENTRAL_AUTH_API_RATE_LIMIT', 120),
    ],
];
