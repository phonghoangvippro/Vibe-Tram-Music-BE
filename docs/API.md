# Vibe Trạm API v1

Base path: `/api/v1`. Endpoint bảo vệ dùng header `Authorization: Bearer <token>`.

## Auth

- `POST /auth/register` — `name`, `email`, `password`, `password_confirmation`, `device_name?`
- `POST /auth/login` — `email`, `password`, `device_name?`
- `POST /auth/logout` — cần đăng nhập

## Trang chủ, khám phá và Spotify catalog

- `GET /home`
- `GET /discover?genre=pop&limit=20`
- `GET /search?q=son+tung&limit=20&offset=0`
- `GET /spotify/tracks/{spotifyId}`
- `GET /spotify/albums/{spotifyId}`
- `GET /spotify/artists/{spotifyId}`
- `GET /spotify/playlists/{spotifyId}`

Mỗi resource Spotify luôn có `source: spotify`, `spotify_id`, `spotify_url`; track có thêm `spotify_uri`, `cover_url`, `preview_url` và alias `audio_url` nullable để tương thích model Flutter. ID Spotify là chuỗi, vì vậy model FE khi nối API cần đổi `Song.id` từ `int` sang `String`.

## Spotify OAuth PKCE

- `GET /spotify/connect` — tạo authorization URL và state
- Mở `authorization_url` bằng browser/app auth session
- Spotify redirect về `vibetram://spotify/callback?code=...&state=...`
- FE gửi `POST /spotify/callback` với `code`, `state`
- `GET /spotify/player-token` — trả token người dùng, tự refresh khi gần hết hạn
- `DELETE /spotify/connect` — bỏ liên kết

## Thư viện

- `GET /library`
- `PUT|DELETE /library/favorites/{spotifyId}`
- `PUT|DELETE /library/artists/{spotifyId}`
- `POST /library/history` — `spotify_id`, `progress_seconds?`

## Playlist Vibe Trạm

- `GET /playlists`, `GET /playlists/{id}`
- `POST /playlists` — `name`, `description?`, `is_public?`
- `PATCH|DELETE /playlists/{id}`
- `POST /playlists/{id}/songs` — `spotify_id`
- `DELETE /playlists/{id}/songs/{spotifyId}`

## Hồ sơ và cài đặt

- `GET|PATCH /me`
- `PUT /me/password` — `current_password`, `password`, `password_confirmation`
- `PUT /me/settings` — `audio_quality`, `normalize_volume`, `sleep_timer_minutes`, `finish_current_song`

## Gói đăng ký

- `GET /subscription-plans`
- `POST /subscriptions` — `plan: student|individual|family`

Endpoint đăng ký chỉ tạo trạng thái `pending`; cần tích hợp cổng thanh toán riêng trước khi kích hoạt dịch vụ trả phí.
