<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Playlist extends Model
{
    protected $fillable = ['user_id', 'name', 'description', 'cover_url', 'is_public'];
    protected $casts = ['is_public' => 'boolean'];
    public function songs() { return $this->belongsToMany(Song::class)->withPivot('position')->orderByPivot('position')->withTimestamps(); }
    public function user() { return $this->belongsTo(User::class); }
}
