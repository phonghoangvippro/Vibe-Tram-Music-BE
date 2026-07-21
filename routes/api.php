<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ArtistController;
use App\Http\Controllers\Api\V1\LibraryController;
use App\Http\Controllers\Api\V1\PlaylistController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SongController;
use App\Http\Controllers\Api\V1\SpotifyCatalogController;
use App\Http\Controllers\Api\V1\SpotifyConnectController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json(['status' => 'ok']));
    Route::post('/auth/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/home', [SpotifyCatalogController::class, 'home']);
    Route::get('/discover', [SpotifyCatalogController::class, 'discover']);
    Route::get('/search', [SpotifyCatalogController::class, 'search']);
    Route::get('/spotify/tracks/{spotifyId}', [SpotifyCatalogController::class, 'track']);
    Route::get('/spotify/albums/{spotifyId}', [SpotifyCatalogController::class, 'album']);
    Route::get('/spotify/artists/{spotifyId}', [SpotifyCatalogController::class, 'artist']);
    Route::get('/spotify/playlists/{spotifyId}', [SpotifyCatalogController::class, 'playlist']);
    Route::get('/audius/tracks/{spotifyId}', [SpotifyCatalogController::class, 'track']);
    Route::get('/audius/artists/{spotifyId}', [SpotifyCatalogController::class, 'artist']);
    Route::get('/audius/playlists/{spotifyId}', [SpotifyCatalogController::class, 'playlist']);
    Route::get('/subscription-plans', [SubscriptionController::class, 'plans']);
    Route::apiResource('songs', SongController::class)->only(['index', 'show']);
    Route::apiResource('playlists', PlaylistController::class)->only(['index', 'show']);
    Route::apiResource('artists', ArtistController::class)->only(['index', 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/me', [ProfileController::class, 'show']);
        Route::patch('/me', [ProfileController::class, 'update']);
        Route::post('/me/avatar', [ProfileController::class, 'avatar']);
        Route::put('/me/password', [ProfileController::class, 'password']);
        Route::put('/me/settings', [ProfileController::class, 'settings']);
        Route::get('/library', [LibraryController::class, 'index']);
        Route::get('/library/playlists/{playlist}', [PlaylistController::class, 'mine']);
        Route::put('/library/favorites/{spotifyId}', [LibraryController::class, 'favorite']);
        Route::delete('/library/favorites/{spotifyId}', [LibraryController::class, 'unfavorite']);
        Route::post('/library/history', [LibraryController::class, 'history']);
        Route::put('/library/artists/{spotifyId}', [LibraryController::class, 'followArtist']);
        Route::delete('/library/artists/{spotifyId}', [LibraryController::class, 'unfollowArtist']);
        Route::post('/playlists', [PlaylistController::class, 'store']);
        Route::post('/playlists/{playlist}/songs', [PlaylistController::class, 'attachSong']);
        Route::delete('/playlists/{playlist}/songs/{spotifyId}', [PlaylistController::class, 'detachSong']);
        Route::patch('/playlists/{playlist}', [PlaylistController::class, 'update']);
        Route::delete('/playlists/{playlist}', [PlaylistController::class, 'destroy']);
        Route::post('/subscriptions', [SubscriptionController::class, 'subscribe']);
        Route::get('/spotify/connect', [SpotifyConnectController::class, 'authorizationUrl']);
        Route::post('/spotify/callback', [SpotifyConnectController::class, 'callback']);
        Route::get('/spotify/player-token', [SpotifyConnectController::class, 'token']);
        Route::delete('/spotify/connect', [SpotifyConnectController::class, 'disconnect']);
    });
});
