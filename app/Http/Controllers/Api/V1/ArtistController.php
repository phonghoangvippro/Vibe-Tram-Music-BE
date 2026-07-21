<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Artist;

class ArtistController extends Controller
{
    public function index() { return Artist::withCount('songs')->paginate(20); }
    public function show(Artist $artist) { return $artist->load('songs'); }
}

