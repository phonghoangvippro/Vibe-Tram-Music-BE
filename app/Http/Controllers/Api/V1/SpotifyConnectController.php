<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SpotifyConnectController extends Controller
{
    public function authorizationUrl(Request $request)
    {
        $state = Str::random(48);
        $verifier = $this->base64Url(random_bytes(64));
        $challenge = $this->base64Url(hash('sha256', $verifier, true));
        Cache::put('spotify.pkce.'.$state, ['user_id' => $request->user()->id, 'verifier' => $verifier], now()->addMinutes(10));

        $query = http_build_query([
            'client_id' => config('spotify.client_id'),
            'response_type' => 'code',
            'redirect_uri' => config('spotify.redirect_uri'),
            'scope' => implode(' ', ['user-read-email', 'user-library-read', 'user-library-modify', 'playlist-read-private', 'playlist-modify-private', 'user-read-playback-state', 'user-modify-playback-state', 'streaming']),
            'code_challenge_method' => 'S256',
            'code_challenge' => $challenge,
            'state' => $state,
        ]);

        return response()->json(['authorization_url' => config('spotify.accounts_url').'/authorize?'.$query, 'state' => $state]);
    }

    public function callback(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string'], 'state' => ['required', 'string']]);
        $pkce = Cache::pull('spotify.pkce.'.$data['state']);
        abort_unless($pkce && $pkce['user_id'] === $request->user()->id, 422, 'State OAuth không hợp lệ hoặc đã hết hạn.');

        $tokens = Http::asForm()->acceptJson()->timeout(config('spotify.timeout'))->post(config('spotify.accounts_url').'/api/token', [
            'grant_type' => 'authorization_code',
            'client_id' => config('spotify.client_id'),
            'code' => $data['code'],
            'redirect_uri' => config('spotify.redirect_uri'),
            'code_verifier' => $pkce['verifier'],
        ])->throw()->json();

        $this->saveTokens($request, $tokens);
        return response()->json(['message' => 'Đã liên kết Spotify.', 'expires_at' => $request->user()->fresh()->spotify_token_expires_at]);
    }

    public function token(Request $request)
    {
        $user = $request->user();
        abort_unless($user->spotify_refresh_token, 404, 'Tài khoản chưa liên kết Spotify.');

        if (! $user->spotify_access_token || $user->spotify_token_expires_at?->lte(now()->addMinute())) {
            $tokens = Http::asForm()->acceptJson()->withBasicAuth(config('spotify.client_id'), config('spotify.client_secret'))
                ->post(config('spotify.accounts_url').'/api/token', ['grant_type' => 'refresh_token', 'refresh_token' => $user->spotify_refresh_token])->throw()->json();
            $this->saveTokens($request, $tokens);
            $user->refresh();
        }

        return response()->json(['access_token' => $user->spotify_access_token, 'expires_at' => $user->spotify_token_expires_at, 'token_type' => 'Bearer']);
    }

    public function disconnect(Request $request)
    {
        $request->user()->update(['spotify_access_token' => null, 'spotify_refresh_token' => null, 'spotify_token_expires_at' => null]);
        return response()->json(['message' => 'Đã hủy liên kết Spotify.']);
    }

    private function saveTokens(Request $request, array $tokens): void
    {
        $request->user()->update([
            'spotify_access_token' => $tokens['access_token'],
            'spotify_refresh_token' => $tokens['refresh_token'] ?? $request->user()->spotify_refresh_token,
            'spotify_token_expires_at' => now()->addSeconds(($tokens['expires_in'] ?? 3600) - 30),
        ]);
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
