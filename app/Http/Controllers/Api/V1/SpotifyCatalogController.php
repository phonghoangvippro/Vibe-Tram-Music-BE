<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Audius\AudiusApi;
use App\Services\Audius\AudiusMapper;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

// Kept under the old class name so existing mobile routes remain compatible.
class SpotifyCatalogController extends Controller
{
    public function __construct(private AudiusApi $audius, private AudiusMapper $mapper) {}

    public function home()
    {
        $tracks = collect([
            ...$this->tracks('/tracks/search', ['query' => 'Vietnamese music', 'limit' => 30]),
            ...$this->tracks('/tracks/search', ['query' => 'nhạc Việt', 'limit' => 30]),
            ...$this->tracks('/tracks/search', ['query' => 'Viet remix', 'limit' => 30]),
        ])->unique('audius_id')->take(50)->values()->all();

        return response()->json([
            'featured' => array_slice($tracks, 0, 8),
            'new_releases' => array_slice($tracks, 8, 8),
            'trending_tracks' => $tracks,
            'playlists' => [],
            'source' => 'audius',
        ]);
    }

    public function discover(Request $request)
    {
        $query = $request->string('genre', 'nhac viet')->toString();
        $limit = min(max($request->integer('limit', 50), 1), 100);
        $normalized = Str::lower(Str::ascii($query));
        $isVietnameseCatalogQuery = in_array($normalized, [
            'nhac viet',
            'v-pop',
            'vpop',
            'vietnamese music',
        ], true);

        $tracks = $isVietnameseCatalogQuery
            ? collect([
                ...$this->tracks('/tracks/search', ['query' => 'Vietnamese music', 'limit' => $limit]),
                ...$this->tracks('/tracks/search', ['query' => 'nhac viet', 'limit' => $limit]),
                ...$this->tracks('/tracks/search', ['query' => 'Viet remix', 'limit' => $limit]),
            ])->unique('audius_id')->take($limit)->values()->all()
            : $this->tracks('/tracks/search', ['query' => $query, 'limit' => $limit]);

        return response()->json([
            'tracks' => $tracks,
            'artists' => $this->uniqueArtists($tracks),
            'albums' => [],
            'playlists' => [],
            'source' => 'audius',
        ]);
    }

    public function search(Request $request)
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'max:120'],
            'limit' => ['nullable', 'integer', 'between:1,100'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);
        $normalized = Str::lower(Str::ascii($data['q']));
        $isVietnameseCatalogQuery = in_array($normalized, [
            'nhac viet',
            'v-pop',
            'vpop',
            'vietnamese music',
        ], true);
        if ($isVietnameseCatalogQuery) {
            $allTracks = collect([
                ...$this->tracks('/tracks/search', ['query' => 'Vietnamese music', 'limit' => 50]),
                ...$this->tracks('/tracks/search', ['query' => 'nhac viet', 'limit' => 50]),
                ...$this->tracks('/tracks/search', ['query' => 'Viet remix', 'limit' => 50]),
            ])->unique('audius_id')->values();
            $tracks = $allTracks
                ->slice($data['offset'] ?? 0, $data['limit'] ?? 50)
                ->values()
                ->all();
        } else {
            $tracks = $this->tracks('/tracks/search', [
                'query' => $data['q'],
                'limit' => $data['limit'] ?? 50,
                'offset' => $data['offset'] ?? 0,
            ]);
        }

        return response()->json([
            'tracks' => $tracks,
            'artists' => $this->uniqueArtists($tracks),
            'albums' => [],
            'playlists' => [],
            'source' => 'audius',
        ]);
    }

    public function track(string $audiusId)
    {
        $track = data_get($this->audius->get('/tracks/'.$audiusId), 'data');
        abort_unless(is_array($track), 404, 'Không tìm thấy bài hát Audius.');

        return response()->json($this->mapper->track($track));
    }

    public function artist(string $audiusId)
    {
        $user = data_get($this->audius->get('/users/'.$audiusId), 'data');
        abort_unless(is_array($user), 404, 'Không tìm thấy nghệ sĩ Audius.');
        $tracks = $this->tracks('/users/'.$audiusId.'/tracks', ['limit' => 20]);

        return response()->json([
            ...$this->mapper->artist($user),
            'top_tracks' => $tracks,
        ]);
    }

    public function album(string $audiusId)
    {
        return $this->track($audiusId);
    }

    public function playlist(string $audiusId)
    {
        $playlist = data_get($this->audius->get('/playlists/'.$audiusId), 'data.0');
        abort_unless(is_array($playlist), 404, 'Không tìm thấy playlist Audius.');
        $tracks = $this->tracks('/playlists/'.$audiusId.'/tracks', ['limit' => 50]);

        return response()->json([
            'id' => $playlist['id'] ?? $audiusId,
            'spotify_id' => $playlist['id'] ?? $audiusId,
            'name' => $playlist['playlist_name'] ?? 'Playlist Audius',
            'description' => $playlist['description'] ?? '',
            'cover_url' => data_get($playlist, 'artwork.480x480'),
            'tracks' => $tracks,
            'source' => 'audius',
        ]);
    }

    private function tracks(string $path, array $query): array
    {
        return collect(data_get($this->audius->get($path, $query), 'data', []))
            ->filter(fn ($item) => is_array($item))
            ->map(fn ($item) => $this->mapper->track($item))
            ->values()
            ->all();
    }

    private function uniqueArtists(array $tracks): array
    {
        return collect($tracks)->pluck('artist')->filter()->unique('id')->values()->all();
    }
}
