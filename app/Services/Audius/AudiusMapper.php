<?php

namespace App\Services\Audius;

use App\Models\Artist;
use App\Models\Song;

class AudiusMapper
{
    public function __construct(private AudiusApi $api) {}

    public function track(array $track): array
    {
        $id = (string) ($track['id'] ?? '');
        $user = $track['user'] ?? [];

        return [
            'id' => $id,
            'spotify_id' => $id,
            'audius_id' => $id,
            'title' => $track['title'] ?? 'Không tên',
            'artist' => [
                'id' => $user['id'] ?? null,
                'name' => $user['name'] ?? 'Không rõ nghệ sĩ',
                'handle' => $user['handle'] ?? null,
                'avatar_url' => data_get($user, 'profile_picture.480x480'),
            ],
            'album' => ['name' => $track['album_name'] ?? null],
            'cover_url' => data_get($track, 'artwork.480x480') ?? data_get($track, 'artwork.150x150'),
            'artwork' => $track['artwork'] ?? null,
            'duration_seconds' => (int) ($track['duration'] ?? 0),
            'description' => $track['description'] ?? null,
            'release_date' => $track['release_date'] ?? $track['created_at'] ?? null,
            'genre' => $track['genre'] ?? null,
            'mood' => $track['mood'] ?? null,
            'tags' => isset($track['tags'])
                ? array_values(array_filter(array_map('trim', explode(',', $track['tags']))))
                : [],
            'play_count' => (int) ($track['play_count'] ?? 0),
            'favorite_count' => (int) ($track['favorite_count'] ?? 0),
            'repost_count' => (int) ($track['repost_count'] ?? 0),
            'comment_count' => (int) ($track['comment_count'] ?? 0),
            'downloadable' => (bool) ($track['downloadable'] ?? false),
            'audio_url' => $id !== '' ? $this->api->streamUrl($id) : null,
            'permalink_url' => $track['permalink'] ?? null,
            'is_playable' => ! ($track['is_delete'] ?? false),
            'source' => 'audius',
        ];
    }

    public function artist(array $user): array
    {
        return [
            'id' => $user['id'] ?? null,
            'spotify_id' => $user['id'] ?? null,
            'audius_id' => $user['id'] ?? null,
            'name' => $user['name'] ?? 'Không rõ nghệ sĩ',
            'avatar_url' => data_get($user, 'profile_picture.480x480'),
            'handle' => $user['handle'] ?? null,
            'bio' => $user['bio'] ?? null,
            'location' => $user['location'] ?? null,
            'follower_count' => (int) ($user['follower_count'] ?? 0),
            'track_count' => (int) ($user['track_count'] ?? 0),
            'is_verified' => (bool) ($user['is_verified'] ?? false),
            'source' => 'audius',
        ];
    }

    public function persistTrack(array $track): Song
    {
        $user = $track['user'] ?? [];
        $artist = Artist::updateOrCreate(
            ['spotify_id' => $user['id'] ?? 'audius-unknown'],
            [
                'name' => $user['name'] ?? 'Không rõ nghệ sĩ',
                'username' => $user['handle'] ?? null,
                'avatar_url' => data_get($user, 'profile_picture.480x480'),
                'permalink_url' => $user['permalink'] ?? null,
            ],
        );

        $id = (string) ($track['id'] ?? '');
        return Song::updateOrCreate(
            ['spotify_id' => $id],
            [
                'artist_id' => $artist->id,
                'title' => $track['title'] ?? 'Không tên',
                'album' => $track['album_name'] ?? null,
                'cover_url' => data_get($track, 'artwork.480x480'),
                'audio_url' => $this->api->streamUrl($id),
                'permalink_url' => $track['permalink'] ?? null,
                'access' => 'playable',
                'duration_seconds' => (int) ($track['duration'] ?? 0),
            ],
        );
    }
}
