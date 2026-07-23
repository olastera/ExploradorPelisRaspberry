# AGENTS.md

## Project Overview
PHP file explorer for a movie/TV show library at `pi.iespai.com/peliculas/`. Serves on Apache (port 8060 internally, proxied via HTTPS on port 443).

## Stack
- PHP 8.x (no curl extension — use `file_get_contents`)
- Apache2 with mod_proxy, mod_ssl, mod_rewrite, mod_headers
- Bootstrap 5.3 + Bootstrap Icons
- Docker (WordPress on :8080, MySQL on :3306)
- No JS build tools, no composer — pure vanilla PHP/JS

## Architecture
- `index.php` — Admin-only file explorer (table view with delete/rename/extract/clipboard/user management). Redirects `role=user` to `index_usuaris.php`.
- `index_usuaris.php` — User-facing card view (poster folders, movie cards with play/copy/trailer, pagination, search). Admins can preview via "Vista Usuaris" button.
- `security.php` — Auth module (reads users from `.users.json`, session-based, CSRF protection, 2h timeout)
- `serve.php` — Authenticated file proxy (all video/file access goes through here)
- `imdb_search.php` — IMDb poster/plot proxy (IMDb suggestion API + OMDb + MyMemory translation)
- `convert.php` — Video conversion API (admin only). Actions: `start` (POST, CSRF), `status` (GET), `list` (GET), `cancel` (POST), `delete` (POST), `gentoken` (GET). Queue-based — max 2 concurrent, rest go `pending`.
- `conversiones.php` — Status page for video conversions with progress bars, queue positions, cancel buttons. Auto-refresh every 3s while conversions active.
- `.conversions/` — Directory storing conversion state (`{id}.json`) and ffmpeg stderr logs (`{id}.log`). Gitignored.
- `.imdb_cache/` — File-based JSON cache for IMDb results (30-day TTL)
- `.users.json` — User storage (auto-created with hashed passwords on first run)
- `.htaccess` — Blocks direct file access (only PHP scripts allowed)
- `splaitmontserrat/` — Separate subproject (school website)
- `juegos/` — Games subdirectory

## Users
- **admin** (`PiOscar`): Full table view with delete/rename/extract/clipboard + user management. "Vista Usuaris" button to preview card view.
- **user/viewer** (`Familia!`): Card view with play + copy URL buttons only + pagination/search. Redirected from `index.php`.
- Users managed via web UI (admin → "Usuaris" button)
- Passwords hashed with `password_hash()` (bcrypt)
- CSRF tokens on all POST forms
- Session timeout: 2h inactivity

## Security
- Direct file URLs blocked via `.htaccess` (returns 403 Forbidden)
- All file access goes through `serve.php` which checks authentication via `security.php`
- Path traversal prevented via `validatePath()` (`realpath()` + base path check)
- CSRF tokens on all POST operations
- Passwords stored hashed in `.users.json` (never in plaintext)
- Session timeout after 2h inactivity

## Apache Routing (pi.iespai.com)
```
/                  → WordPress (Docker :8080)
/peliculas/        → File explorer (Apache :8060)
/transmision/      → File explorer (Apache :8060)
/transmission/     → Transmission WebUI (:9091, auth required)
```
Config: `/etc/apache2/sites-enabled/000-default-le-ssl.conf`
**ProxyPass order matters** — specific routes must come before catch-all `ProxyPass /`.

## Key Patterns
- All file operations go through `validatePath()` in security.php
- Hidden files (dotfiles) are filtered: `$item[0] === '.'`
- PHP files are hidden from listing
- Video extensions: mp4, mkv, avi, mov, webm, ogg, wmv, flv, m4v, ts, vob
- POST actions: delete, rename, clean/duplicate, clipboard (copy/cut/paste), extract videos, user management
- IMDb posters loaded async via JS in batches of 5, with shimmer loading animation
- File URLs use `serve.php?file=...` (never direct paths)
- Copied URLs use JS `fullUrl()` which builds absolute URL from `window.location.origin + window.location.pathname` (PHP can't detect proxy prefix `/peliculas/` — it's stripped by Apache ProxyPass)
- `index_usuaris.php` paginates client-side (JS shows/hides cards), with per-page select (10/15/25/30) and real-time search filtering

## User Management Functions (`security.php`)
- `usersLoad()` / `usersSave()` — Read/write `.users.json`
- `usersMigrate()` — Create default users on first run
- `usersCreate($username, $password, $role)` — Add user
- `usersUpdate($oldUser, $newUser, $password, $role)` — Edit user
- `usersDelete($username)` — Delete user (prevents removing last admin)
- `csrfToken()` / `csrfVerify($token)` — CSRF protection

## Langflow (AI Workflows)
- **URL:** `http://192.168.0.134:7860` (local)
- **Credentials:** admin / lf_2026_Pi89klt
- **API Key:** `sk-8yItJcDddBm4fy91WAp8UF4HBP0n3YKkVq4sFdoFIKg`
- **Flow:** "Buscador de Noticias OpenCode" (ID: `ceb5c8e7-de2a-4dd5-8c7c-f0f688c8f525`)
- **Docker:** langflow + PostgreSQL at `/mnt/disco/langflow/`

## Telegram Integration
- **Bot:** @opencode_news_bot (via @BotFather)
- **Chat ID:** 570808422 (Oscar Lastera)
- **Cron:** Daily at 9:00 AM (calls Langflow run API directly)
- **Log:** `/mnt/disco/langflow/telegram_news.log`

## Commands
```bash
# Apache
sudo apache2ctl configtest
sudo systemctl reload apache2

# Check ports
ss -tlnp | grep -E '(8080|8060|443|80)'

# Docker
docker ps
docker logs iespai_wordpress

# Langflow
docker ps | grep langflow

# Cron
crontab -l  # View scheduled tasks
```

## Gotchas
- `curl` extension is NOT available — always use `file_get_contents` for HTTP requests
- `$_SERVER['PHP_SELF']` may differ when proxied vs direct access
- Form actions in index.php use relative URLs (work under `/peliculas/` proxy)
- Copied URLs use `fullUrl()` JS function (not PHP) because `$_SERVER` vars lose the `/peliculas/` prefix behind ProxyPass
- `.users.json` is auto-created with default users — delete it to reset
- After `.htaccess` changes, `sudo systemctl reload apache2` is needed (not restart)
