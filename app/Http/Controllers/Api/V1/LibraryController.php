<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ListeningHistory;
use App\Models\Artist;
use App\Models\Song;
use App\Services\Audius\AudiusApi;
use App\Services\Audius\AudiusMapper;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    public function __construct(private AudiusApi $audius, private AudiusMapper $mapper) {}

    public function index(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'favorite_songs' => $user->favoriteSongs()->with('artist')->latest('favorite_songs.created_at')->get(),
            'playlists' => $user->playlists()->withCount('songs')->latest()->get(),
            'followed_artists' => $user->followedArtists()->latest('followed_artists.created_at')->get(),
            'recently_played' => $user->listeningHistories()->with('song.artist')->latest('listened_at')->limit(30)->get(),
        ]);
    }

    public function favorite(Request $request, string $spotifyId)
    {
        $song = $this->audiusSong($spotifyId);
        $request->user()->favoriteSongs()->syncWithoutDetaching([$song->id]);
        return response()->json(['message' => 'Đã thêm vào yêu thích.', 'song' => $song->load('artist')], 201);
    }

    public function unfavorite(Request $request, string $spotifyId)
    {
        if ($song = Song::where('spotify_id', $spotifyId)->first()) {
            $request->user()->favoriteSongs()->detach($song->id);
        }
        return response()->json(['message' => 'Đã xóa khỏi yêu thích.']);
    }

    public function history(Request $request)
    {
        $data = $request->validate(['spotify_id' => ['required', 'string', 'max:100'], 'progress_seconds' => ['nullable', 'integer', 'min:0']]);
        $song = $this->audiusSong($data['spotify_id']);
        $history = ListeningHistory::create(['user_id' => $request->user()->id, 'song_id' => $song->id, 'progress_seconds' => $data['progress_seconds'] ?? 0, 'listened_at' => now()]);
        return response()->json($history->load('song.artist'), 201);
    }

    public function followArtist(Request $request, string $spotifyId)
    {
        $remote = data_get($this->audius->get('/users/'.$spotifyId), 'data', []);
        $artist = Artist::updateOrCreate(['spotify_id' => $spotifyId], [
            'name' => $remote['name'],
            'username' => $remote['handle'] ?? $remote['name'],
            'avatar_url' => data_get($remote, 'profile_picture.480x480'),
            'permalink_url' => $remote['permalink'] ?? null,
        ]);
        $request->user()->followedArtists()->syncWithoutDetaching([$artist->id]);
        return response()->json(['message' => 'Đã theo dõi nghệ sĩ.', 'artist' => $artist], 201);
    }

    public function unfollowArtist(Request $request, string $spotifyId)
    {
        if ($artist = Artist::where('spotify_id', $spotifyId)->first()) {
            $request->user()->followedArtists()->detach($artist->id);
        }
        return response()->json(['message' => 'Đã bỏ theo dõi nghệ sĩ.']);
    }

    private function audiusSong(string $spotifyId): Song
    {
        return Song::where('spotify_id', $spotifyId)->first()
            ?? $this->mapper->persistTrack(data_get($this->audius->get('/tracks/'.$spotifyId), 'data', []));
    }
}
