<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Artist extends Model
{
    protected $fillable = ['spotify_id', 'name', 'username', 'permalink_url', 'avatar_url', 'bio'];
    public function songs() { return $this->hasMany(Song::class); }
}
