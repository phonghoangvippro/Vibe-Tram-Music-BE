<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Song extends Model
{
    protected $fillable = ['spotify_id', 'artist_id', 'title', 'album', 'cover_url', 'audio_url', 'permalink_url', 'access', 'playback_count', 'likes_count', 'duration_seconds', 'genre', 'released_at'];
    protected $casts = ['released_at' => 'date'];
    public function artist() { return $this->belongsTo(Artist::class); }
    public function playlists() { return $this->belongsToMany(Playlist::class)->withPivot('position')->withTimestamps(); }
}
