# Vibe-Tram-Music-BE

Backend Laravel 12 độc lập cho ứng dụng Flutter Vibe Trạm. Spotify Web API là nguồn catalog; dữ liệu riêng của người dùng (playlist, yêu thích, lịch sử, hồ sơ và thiết lập) được lưu trong database của Vibe Trạm.

## Yêu cầu

- PHP 8.2+
- Composer
- Spotify Developer App
- SQLite (mặc định) hoặc MySQL

## Cài đặt

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

Điền thông tin app tạo tại Spotify Developer Dashboard:

```dotenv
SPOTIFY_CLIENT_ID=...
SPOTIFY_CLIENT_SECRET=...
SPOTIFY_REDIRECT_URI=vibetram://spotify/callback
SPOTIFY_MARKET=VN
```

Base URL cho Flutter Android emulator: `http://10.0.2.2:8000/api/v1`.

## Kiến trúc dữ liệu

- Spotify: track, artist, album, playlist metadata và tìm kiếm.
- Laravel/Sanctum: tài khoản Vibe Trạm và Bearer token.
- Database Vibe Trạm: playlist cá nhân, bài yêu thích, nghệ sĩ theo dõi, lịch sử nghe, thiết lập âm thanh và gói đăng ký.
- Spotify OAuth PKCE: cấp user access token cho Spotify SDK/player hợp lệ.

## Lưu ý phát nhạc

Spotify Web API không cung cấp URL âm thanh đầy đủ. API trả `spotify_uri`, `spotify_url` và `preview_url` nếu Spotify còn cung cấp trường này. `preview_url` hiện đã deprecated và có thể là `null`. Phát toàn bài phải dùng Spotify SDK với token từ `GET /api/v1/spotify/player-token`; không proxy, tải xuống hoặc lưu trữ audio Spotify.

Danh sách endpoint chi tiết nằm tại [docs/API.md](docs/API.md).
