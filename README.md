# Prayer Times

Laravel 13 backend for the Prayer Times Android app: a small read-only JSON API plus a landing page.

## Requirements

- PHP 8.3 or newer (`pdo_mysql`, `mbstring`, `openssl`, `ctype`, `json`)
- MySQL 8.0
- Composer (local machine only; not needed on the server if you upload `vendor/`)

## Local setup

```bash
composer setup            # install, create .env, generate APP_KEY
# edit .env: DB_DATABASE / DB_USERNAME / DB_PASSWORD
# for local work also set APP_ENV=local, APP_DEBUG=true, LOG_LEVEL=debug
php artisan serve
php artisan test
```

The `prayers` table is filled from an external SQL dump that is not in this repo. Import it
into the database before using the API. `php artisan migrate` only adds whichever of the
expected columns are missing, so it is safe to run against the imported table.

## API

Existing clients depend on these paths and response shapes. Do not change them.

| Endpoint | Returns |
|---|---|
| `GET /api/prayers` | every row, flat |
| `GET /api/prayer/{date}` | flat rows whose `sDate` equals `{date}` exactly |
| `GET /api/prayer/nested/{date}` | one row, times grouped under `prayers` |

When there is no data the response is HTTP 200 with `{"response":"No data available","success":false}`.

## Landing page

Served at `/`, with the privacy policy at `/privacy`. All copy is in [config/site.php](config/site.php)
and the `SITE_*` values in `.env`; styling is plain CSS in `public/css/site.css` (no build step).
Anything marked `TODO` is a placeholder. The privacy policy text in
`resources/views/privacy.blade.php` is a draft and must be replaced before publishing the app.

## Deploying to shared hosting without SSH (e.g. AwardSpace)

Goal: under 15 minutes of downtime. The slow part (uploading `vendor/`) happens while the old site
keeps running; only the cutover causes an outage. No database migration is needed, because the
new migration does nothing when the prayer columns already exist.

### Before cutover (old site stays live)

1. Locally run `composer install --no-dev --optimize-autoloader`. The lockfile is resolved
   against PHP 8.3, so the uploaded `vendor/` runs on 8.3 and newer.
2. Upload the whole project by FTP to a **new folder outside the web root** (for example
   `prayer-v2/`). Do not touch the web root yet.
3. In that folder create `.env` from `.env.example`. The example is already production-safe
   (`APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error`, daily log files,
   `SESSION_DRIVER=array`). Fill in `APP_KEY`, the **same MySQL credentials the old site uses**,
   and `APP_URL`. Keep `APP_DEBUG=false` on the server, or errors expose paths and stack traces.
   Make `storage/` and `bootstrap/cache/` writable.
4. Prepare the new web-root files locally: the contents of `public/` with the two
   `__DIR__.'/../...'` paths in `index.php` pointing at `prayer-v2/`.
5. Check which PHP version the site runs now. The PHP version is a per-site setting, so
   switching it to 8.3+ also affects the old Laravel 8 app. Treat the switch as part of the cutover.

### Cutover (this is the downtime, a few minutes)

1. Back up the current web root and `.env` (download a copy).
2. Switch the site to PHP 8.3 or newer in the control panel.
3. Replace the web-root files with the new `public/` contents.
4. Check `/up`, `/`, `/api/prayers` and `/api/prayer/nested/<a known sDate>`.

### Rollback (under 5 minutes)

Restore the backed-up web-root files and switch PHP back to the old version. The database was
never changed, so there is nothing to undo there. Keep the backup and the old app folder until
the new site has run cleanly for a day.

## Files in `storage/`

- `storage/framework/views/`: compiled Blade templates, a handful of files.
- `storage/framework/cache/data/`: rate-limit counters (60 requests/minute per IP), one small file
  per client per minute. Laravel does not delete expired ones, so clear this folder now and then on
  shared hosting. `CACHE_STORE=database` (with a cache table) avoids the files if inode limits bite.
- `storage/logs/`: one file per day (`LOG_STACK=daily`), errors only. Delete old ones occasionally.
- Sessions are unused, so `SESSION_DRIVER=array` writes no session files.
