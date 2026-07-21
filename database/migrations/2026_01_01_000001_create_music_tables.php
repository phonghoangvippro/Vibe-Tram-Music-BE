<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email')->unique(); $table->timestamp('email_verified_at')->nullable(); $table->string('password'); $table->string('phone')->nullable(); $table->date('birthday')->nullable(); $table->string('gender', 20)->nullable(); $table->string('avatar_url')->nullable(); $table->json('settings')->nullable(); $table->text('spotify_access_token')->nullable(); $table->text('spotify_refresh_token')->nullable(); $table->timestamp('spotify_token_expires_at')->nullable(); $table->rememberToken(); $table->timestamps();
        });
        Schema::create('artists', function (Blueprint $table) {
            $table->id(); $table->string('spotify_id')->nullable()->unique(); $table->string('name'); $table->string('username')->nullable(); $table->string('permalink_url')->nullable(); $table->string('avatar_url')->nullable(); $table->text('bio')->nullable(); $table->timestamps();
        });
        Schema::create('songs', function (Blueprint $table) {
            $table->id(); $table->string('spotify_id')->nullable()->unique(); $table->foreignId('artist_id')->constrained()->cascadeOnDelete(); $table->string('title'); $table->string('album')->nullable(); $table->string('cover_url')->nullable(); $table->string('audio_url')->nullable(); $table->string('permalink_url')->nullable(); $table->string('access', 20)->default('playable'); $table->unsignedBigInteger('playback_count')->default(0); $table->unsignedBigInteger('likes_count')->default(0); $table->unsignedInteger('duration_seconds')->default(0); $table->string('genre')->nullable(); $table->date('released_at')->nullable(); $table->timestamps();
        });
        Schema::create('playlists', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('name'); $table->text('description')->nullable(); $table->string('cover_url')->nullable(); $table->boolean('is_public')->default(false); $table->timestamps();
        });
        Schema::create('playlist_song', function (Blueprint $table) {
            $table->id(); $table->foreignId('playlist_id')->constrained()->cascadeOnDelete(); $table->foreignId('song_id')->constrained()->cascadeOnDelete(); $table->unsignedInteger('position')->default(0); $table->timestamps(); $table->unique(['playlist_id', 'song_id']);
        });
        Schema::create('listening_histories', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->foreignId('song_id')->constrained()->cascadeOnDelete(); $table->unsignedInteger('progress_seconds')->default(0); $table->timestamp('listened_at'); $table->timestamps();
        });
        Schema::create('favorite_songs', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->foreignId('song_id')->constrained()->cascadeOnDelete(); $table->timestamps(); $table->unique(['user_id', 'song_id']);
        });
        Schema::create('followed_artists', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->foreignId('artist_id')->constrained()->cascadeOnDelete(); $table->timestamps(); $table->unique(['user_id', 'artist_id']);
        });
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('plan')->default('free'); $table->string('status')->default('active'); $table->timestamp('starts_at')->nullable(); $table->timestamp('ends_at')->nullable(); $table->timestamps();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id(); $table->morphs('tokenable'); $table->string('name'); $table->string('token', 64)->unique(); $table->text('abilities')->nullable(); $table->timestamp('last_used_at')->nullable(); $table->timestamp('expires_at')->nullable()->index(); $table->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('personal_access_tokens'); Schema::dropIfExists('subscriptions'); Schema::dropIfExists('followed_artists'); Schema::dropIfExists('favorite_songs'); Schema::dropIfExists('listening_histories'); Schema::dropIfExists('playlist_song'); Schema::dropIfExists('playlists'); Schema::dropIfExists('songs'); Schema::dropIfExists('artists'); Schema::dropIfExists('users');
    }
};
