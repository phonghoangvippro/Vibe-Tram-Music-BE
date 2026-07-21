<?php

return [
    'url' => env('AUDIUS_API_URL', 'https://api.audius.co/v1'),
    'app_name' => env('AUDIUS_APP_NAME', 'VibeTram'),
    'api_key' => env('AUDIUS_API_KEY'),
    'timeout' => (int) env('AUDIUS_TIMEOUT', 20),
];
