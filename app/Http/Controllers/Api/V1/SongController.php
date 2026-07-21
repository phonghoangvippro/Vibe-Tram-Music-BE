<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Song;

class SongController extends Controller
{
    public function index() { return Song::with('artist')->latest()->paginate(20); }
    public function show(Song $song) { return $song->load('artist'); }
}

