<?php

namespace App\Services\Spotify;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SpotifyApi
{
    public function get(string $path, array $query = []): array
    {
        $response = $this->client()->get(ltrim($path, '/'), array_filter(
            $query,
            fn ($value) => $value !== null && $value !== '',
        ));

        if ($response->status() === 401) {
            Cache::forget('spotify.app_token');
            $response = $this->client()->get(ltrim($path, '/'), $query);
        }

        try {
            return $response->throw()->json() ?? [];
        } catch (RequestException $exception) {
            throw new RuntimeException(
                data_get($response->json(), 'error.message', 'Spotify API không khả dụng.'),
                $response->status(),
                $exception,
            );
        }
    }

    public function token(): string
    {
        return Cache::remember('spotify.app_token', now()->addMinutes(50), function (): string {
            $clientId = config('spotify.client_id');
            $clientSecret = config('spotify.client_secret');

            if (! $clientId || ! $clientSecret) {
                throw new RuntimeException('Chưa cấu hình SPOTIFY_CLIENT_ID và SPOTIFY_CLIENT_SECRET.');
            }

            $response = Http::asForm()
                ->acceptJson()
                ->withBasicAuth($clientId, $clientSecret)
                ->timeout(config('spotify.timeout'))
                ->post(config('spotify.accounts_url').'/api/token', [
                    'grant_type' => 'client_credentials',
                ])
                ->throw();

            return $response->json('access_token');
        });
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(config('spotify.api_url'))
            ->acceptJson()
            ->withToken($this->token())
            ->timeout(config('spotify.timeout'))
            ->retry(2, 250, throw: false);
    }
}
