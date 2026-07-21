<?php

namespace App\Services\Spotify;

use App\Models\Artist;
use App\Models\Song;

class SpotifyMapper
{
    public function track(array $track): array
    {
        $artist = $track['artists'][0] ?? [];
        $album = $track['album'] ?? [];

        return [
            'id' => $track['id'] ?? null,
            'spotify_id' => $track['id'] ?? null,
            'title' => $track['name'] ?? 'Không tên',
            'artist' => [
                'id' => $artist['id'] ?? null,
                'name' => $artist['name'] ?? 'Không rõ nghệ sĩ',
                'spotify_url' => data_get($artist, 'external_urls.spotify'),
            ],
            'album' => [
                'id' => $album['id'] ?? null,
                'name' => $album['name'] ?? null,
                'cover_url' => data_get($album, 'images.0.url'),
                'release_date' => $album['release_date'] ?? null,
            ],
            'cover_url' => data_get($album, 'images.0.url'),
            'duration_seconds' => (int) floor(($track['duration_ms'] ?? 0) / 1000),
            'explicit' => (bool) ($track['explicit'] ?? false),
            'preview_url' => $track['preview_url'] ?? null,
            'audio_url' => $track['preview_url'] ?? null,
            'spotify_uri' => $track['uri'] ?? null,
            'spotify_url' => data_get($track, 'external_urls.spotify'),
            'is_playable' => $track['is_playable'] ?? ! isset($track['restrictions']),
            'source' => 'spotify',
        ];
    }

    public function artist(array $artist): array
    {
        return [
            'id' => $artist['id'] ?? null,
            'spotify_id' => $artist['id'] ?? null,
            'name' => $artist['name'] ?? 'Không rõ nghệ sĩ',
            'avatar_url' => data_get($artist, 'images.0.url'),
            'genres' => $artist['genres'] ?? [],
            'spotify_url' => data_get($artist, 'external_urls.spotify'),
            'source' => 'spotify',
        ];
    }

    public function album(array $album): array
    {
        return [
            'id' => $album['id'] ?? null,
            'spotify_id' => $album['id'] ?? null,
            'name' => $album['name'] ?? 'Không tên',
            'cover_url' => data_get($album, 'images.0.url'),
            'artist' => data_get($album, 'artists.0.name'),
            'release_date' => $album['release_date'] ?? null,
            'total_tracks' => $album['total_tracks'] ?? 0,
            'spotify_url' => data_get($album, 'external_urls.spotify'),
            'source' => 'spotify',
        ];
    }

    public function playlist(array $playlist): array
    {
        return [
            'id' => $playlist['id'] ?? null,
            'spotify_id' => $playlist['id'] ?? null,
            'name' => $playlist['name'] ?? 'Không tên',
            'description' => strip_tags($playlist['description'] ?? ''),
            'cover_url' => data_get($playlist, 'images.0.url'),
            'owner' => data_get($playlist, 'owner.display_name'),
            'total_tracks' => data_get($playlist, 'items.total', data_get($playlist, 'tracks.total', 0)),
            'spotify_url' => data_get($playlist, 'external_urls.spotify'),
            'source' => 'spotify',
        ];
    }

    public function persistTrack(array $track): Song
    {
        $artistData = $track['artists'][0] ?? [];
        $artist = Artist::updateOrCreate(
            ['spotify_id' => $artistData['id']],
            [
                'name' => $artistData['name'] ?? 'Không rõ nghệ sĩ',
                'username' => $artistData['name'] ?? null,
                'permalink_url' => data_get($artistData, 'external_urls.spotify'),
            ],
        );

        return Song::updateOrCreate(
            ['spotify_id' => $track['id']],
            [
                'artist_id' => $artist->id,
                'title' => $track['name'] ?? 'Không tên',
                'album' => data_get($track, 'album.name'),
                'cover_url' => data_get($track, 'album.images.0.url'),
                'audio_url' => $track['preview_url'] ?? null,
                'permalink_url' => data_get($track, 'external_urls.spotify'),
                'access' => isset($track['restrictions']) ? 'blocked' : 'playable',
                'duration_seconds' => (int) floor(($track['duration_ms'] ?? 0) / 1000),
                'released_at' => $this->date(data_get($track, 'album.release_date')),
            ],
        );
    }

    private function date(?string $value): ?string
    {
        if (! $value) return null;
        return match (strlen($value)) {
            4 => $value.'-01-01',
            7 => $value.'-01',
            default => $value,
        };
    }
}
