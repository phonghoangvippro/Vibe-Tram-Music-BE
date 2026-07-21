<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Playlist;
use App\Models\Song;
use App\Services\Spotify\SpotifyApi;
use App\Services\Spotify\SpotifyMapper;
use Illuminate\Http\Request;

class PlaylistController extends Controller
{
    public function __construct(private SpotifyApi $spotify, private SpotifyMapper $mapper) {}
    public function index() { return Playlist::where('is_public', true)->withCount('songs')->latest()->paginate(20); }
    public function show(Playlist $playlist) {
        abort_unless($playlist->is_public, 404);
        return $playlist->load('songs.artist');
    }
    public function mine(Request $request, Playlist $playlist) {
        abort_unless($playlist->user_id === $request->user()->id, 403);
        return $playlist->load('songs.artist');
    }
    public function store(Request $request) {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string'], 'is_public' => ['boolean']]);
        return response()->json($request->user()->playlists()->create($data), 201);
    }
    public function attachSong(Request $request, Playlist $playlist) {
        abort_unless($playlist->user_id === $request->user()->id, 403);
        $data = $request->validate(['spotify_id' => ['required', 'string', 'max:100']]);
        $song = Song::where('spotify_id', $data['spotify_id'])->first()
            ?? $this->mapper->persistTrack($this->spotify->get('/tracks/'.$data['spotify_id'], ['market' => config('spotify.market')]));
        $playlist->songs()->syncWithoutDetaching([$song->id => ['position' => $playlist->songs()->count()]]);
        return $playlist->load('songs.artist');
    }
    public function update(Request $request, Playlist $playlist) {
        abort_unless($playlist->user_id === $request->user()->id, 403);
        $playlist->update($request->validate(['name' => ['sometimes', 'string', 'max:120'], 'description' => ['nullable', 'string'], 'is_public' => ['boolean']]));
        return $playlist;
    }
    public function destroy(Request $request, Playlist $playlist) {
        abort_unless($playlist->user_id === $request->user()->id, 403);
        $playlist->delete();
        return response()->noContent();
    }
    public function detachSong(Request $request, Playlist $playlist, string $spotifyId) {
        abort_unless($playlist->user_id === $request->user()->id, 403);
        if ($song = Song::where('spotify_id', $spotifyId)->first()) $playlist->songs()->detach($song->id);
        return $playlist->load('songs.artist');
    }
}
