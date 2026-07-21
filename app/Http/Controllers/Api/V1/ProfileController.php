<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function show(Request $request) { return $request->user()->load('subscriptions'); }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'email', 'max:190', 'unique:users,email,'.$request->user()->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'birthday' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female,other'],
            'avatar_url' => ['nullable', 'url', 'max:2048'],
        ]);
        $request->user()->update($data);
        return $request->user()->fresh();
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', 'string', 'min:8', 'confirmed']]);
        $request->user()->update(['password' => $data['password']]);
        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }

    public function avatar(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $user = $request->user();
        if ($user->avatar_url && str_contains($user->avatar_url, '/storage/avatars/')) {
            $oldPath = 'avatars/'.basename(parse_url($user->avatar_url, PHP_URL_PATH));
            Storage::disk('public')->delete($oldPath);
        }

        $path = $request->file('avatar')->store('avatars', 'public');
        $user->update([
            'avatar_url' => $request->getSchemeAndHttpHost().Storage::url($path),
        ]);

        return $user->fresh();
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'audio_quality' => ['nullable', 'in:low,medium,high,lossless'],
            'normalize_volume' => ['nullable', 'boolean'],
            'sleep_timer_minutes' => ['nullable', 'integer', 'between:0,480'],
            'finish_current_song' => ['nullable', 'boolean'],
        ]);
        $request->user()->update(['settings' => [...($request->user()->settings ?? []), ...$data]]);
        return response()->json(['settings' => $request->user()->fresh()->settings]);
    }
}
