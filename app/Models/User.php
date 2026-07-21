<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'phone', 'birthday', 'gender', 'avatar_url', 'settings', 'spotify_access_token', 'spotify_refresh_token', 'spotify_token_expires_at'];
    protected $hidden = ['password', 'remember_token', 'spotify_access_token', 'spotify_refresh_token'];
    protected function casts(): array { return ['email_verified_at' => 'datetime', 'birthday' => 'date', 'password' => 'hashed', 'settings' => 'array', 'spotify_access_token' => 'encrypted', 'spotify_refresh_token' => 'encrypted', 'spotify_token_expires_at' => 'datetime']; }
    public function playlists() { return $this->hasMany(Playlist::class); }
    public function listeningHistories() { return $this->hasMany(ListeningHistory::class); }
    public function favoriteSongs() { return $this->belongsToMany(Song::class, 'favorite_songs')->withTimestamps(); }
    public function followedArtists() { return $this->belongsToMany(Artist::class, 'followed_artists')->withTimestamps(); }
    public function subscriptions() { return $this->hasMany(Subscription::class); }
}
