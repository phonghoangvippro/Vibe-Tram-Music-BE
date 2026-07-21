<?php

return [
    'api_url' => env('SPOTIFY_API_URL', 'https://api.spotify.com/v1'),
    'accounts_url' => env('SPOTIFY_ACCOUNTS_URL', 'https://accounts.spotify.com'),
    'client_id' => env('SPOTIFY_CLIENT_ID'),
    'client_secret' => env('SPOTIFY_CLIENT_SECRET'),
    'redirect_uri' => env('SPOTIFY_REDIRECT_URI', 'vibetram://spotify/callback'),
    'market' => env('SPOTIFY_MARKET', 'VN'),
    'timeout' => (int) env('SPOTIFY_TIMEOUT', 15),
];
