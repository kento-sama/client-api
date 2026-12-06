<?php

return [
    'base_url' => rtrim((string) env('OAUTH_API_URL', 'http://127.0.0.1:8000/api/v1'), '/'),
    'client_id' => env('OAUTH_CLIENT_ID'),
    'client_secret' => env('OAUTH_CLIENT_SECRET'),
    'connect_timeout' => (int) env('OAUTH_CONNECT_TIMEOUT', 5),
    'timeout' => (int) env('OAUTH_TIMEOUT', 15),
    'verify_tls' => env('OAUTH_VERIFY_TLS', true),
];
