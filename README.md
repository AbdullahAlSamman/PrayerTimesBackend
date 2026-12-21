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

## Automated deploy (GitHub Actions)

Pressing **Run workflow** on the Deploy workflow (Actions tab) tests the code, builds a release,
uploads it over FTP, runs migrations, checks the site and rolls back by itself if anything fails.
It is manual only: nothing deploys on push or tag. The target defaults to `staging`; choose
`production` only when you are ready. `ci.yml` also runs tests and Pint on every pull request.

How it works (the site stays live until the final swap, which takes a couple of seconds):

1. Test (`php artisan test`, Pint), then `scripts/build-release.sh` builds `vendor/` with `composer --no-dev`.
2. `scripts/deploy-ftp.sh` uploads to `<app>-next/`, then renames: `<app>` becomes `<app>-prev`
   and `<app>-next` becomes `<app>`. `.env` and `storage/` move across so they are never overwritten.
   `vendor/` is about 95% of the files. It carries a marker (`vendor/.deploy-hash`, a hash of
   `composer.json` and `composer.lock`). When the marker matches the live one, `vendor/` is not
   uploaded: the live `vendor/` is renamed into the new release too, and a rollback hands it back.
   Any change to `composer.json` or `composer.lock` uploads `vendor/` in full once, to `<app>-vendor/`.
   If that run is cancelled or times out, the next run resumes the upload where it stopped.
3. It calls `POST /_deploy/migrate` with the deploy token. That runs `php artisan migrate --force`
   and clears caches, which is how migrations run without SSH.
4. It checks `/up` and `/api/prayers`. If the migration call or the check fails, it swaps the
   previous release back and the job fails.
5. To roll back later: Actions > Deploy > Run workflow > action `rollback` (one release back).

**Write migrations so they are safe for the old code too** (add columns or tables, never rename or
drop in the same release). The new code is live for a few seconds before the migration finishes,
and a rollback does not undo migrations.

### One-time setup

1. On the server, create the app folder (for example `prayer-app`, next to the web root folder)
   and upload a production `.env` into it: your MySQL credentials, `APP_KEY`, `APP_URL`, and
   `DEPLOY_TOKEN` (`openssl rand -hex 32`). The deploy refuses to run without `prayer-app/.env`.
2. Set PHP to 8.3 or newer in the hosting panel. The old Laravel 8 app stops working on current
   PHP, so the first deploy to a site that still runs the old app is the cutover. Back up the web
   root first. The automatic rollback only swaps app folders back and cannot restore the old
   web-root files, so recovering from a failed first cutover is manual: restore the backup and
   switch PHP back. Deploying to an empty staging subdomain first avoids this risk.
3. In GitHub: Settings > Environments. Create `staging` (your test subdomain) first. Create
   `production` (the live site) only when you are ready to publish there, optionally with yourself
   as a required reviewer.
4. Add these to **each** environment, with that site's own folders and URL:

| Kind | Name | Example |
|---|---|---|
| secret | `FTP_HOST` | `ftp.example.com` (add `:port` if not 21) |
| secret | `FTP_USER`, `FTP_PASS` | your FTP login (avoid `"` and `\` in the password) |
| secret | `DEPLOY_TOKEN` | the same value as in the server `.env` |
| variable | `FTP_APP_DIR` | `prayer-app` (relative to the FTP login folder) |
| variable | `FTP_WEB_DIR` | the web root folder, for example `public_html` |
| variable | `APP_PATH_FROM_WEB` | path from the web root to the app folder, for example `../prayer-app` |
| variable | `SITE_URL` | `https://your-domain.example` |
| variable | `FTP_FORCE_TLS` | `1` if the host supports FTPS (recommended); leave empty otherwise |

Plain FTP sends the password unencrypted; use FTPS if AwardSpace offers it for your account.

The first upload (and any deploy where `composer.json` or `composer.lock` changed) sends about
6,000 files (40 MB) and can take a while. Other deploys upload only the app code (about 50 files),
because the live `vendor/` is reused. To force a full `vendor/` upload, bump `vendor-v1` in
`scripts/build-release.sh`. The site keeps serving during every upload.
The scripts were tested end to end against a local FTP server and PHP server (deploy, wrong-token
rollback, manual rollback, `.env` and `storage/` kept); they have not run against AwardSpace itself.

### Testing on a staging subdomain first

Point `staging` at the test subdomain's web root and its own app folder (for example
`FTP_APP_DIR=prayer-app-test`, `SITE_URL=https://test.your-domain.example`), and give it its own
`.env` and `DEPLOY_TOKEN`. **Run workflow** deploys to staging by default. Set up the `production`
environment only when you are ready to publish there (or publish by hand, see below).

Staging shares the live database, so a staging deploy runs migrations on live data:
- Migrations are additive and guarded, and the old app ignores new tables, so the live site is
  not affected. On the first run they add the `cache` and `cache_locks` tables.
- Export the database from phpMyAdmin once before the first staging deploy.
- Never put a destructive migration (drop or rename a column) in a release until staging and
  production run the same code.
- Check the subdomain's PHP setting. If you can set 8.6.1 there only, the live site keeps running
  on its old PHP while you test.

## Deploying by hand (shared hosting without SSH)

Goal: under 15 minutes of downtime. The slow part (uploading `vendor/`) happens while the old site
keeps running; only the cutover causes an outage. No database migration is needed, because the
create and prayer-columns migrations do nothing when the table and columns already exist. The
cache-table migration only matters if you switch to `CACHE_STORE=database`.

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

Restore the backed-up web-root files and switch PHP back to the old version. The prayer data was
never changed. The only database change is the optional `cache` and `cache_locks` tables, which the
old app ignores, so there is nothing to undo there. Keep the backup and the old app folder until
the new site has run cleanly for a day.

## Files in `storage/`

- `storage/framework/views/`: compiled Blade templates, a handful of files.
- `storage/framework/cache/data/`: rate-limit counters (60 requests/minute per IP), two small files
  per client IP, reused on each new window. Laravel does not delete the ones for IPs that never come
  back, so clear this folder now and then on shared hosting. To avoid the files, set `CACHE_STORE=database`
  in `.env` and create the table once. Without SSH, run this in phpMyAdmin (same as the
  `create_cache_table` migration):

  ```sql
  CREATE TABLE `cache` (`key` varchar(255) NOT NULL PRIMARY KEY, `value` mediumtext NOT NULL,
    `expiration` bigint NOT NULL, KEY `cache_expiration_index` (`expiration`));
  CREATE TABLE `cache_locks` (`key` varchar(255) NOT NULL PRIMARY KEY, `owner` varchar(255) NOT NULL,
    `expiration` bigint NOT NULL, KEY `cache_locks_expiration_index` (`expiration`));
  ```

  Laravel never deletes expired cache rows, so the app does it: about 1 API request in 200 runs
  one `DELETE` on expired rows (`AppServiceProvider::pruneExpiredCacheRows`). No cron or MySQL event
  is needed. The default stays `CACHE_STORE=file`.
- `storage/logs/`: one file per day (`LOG_STACK=daily`), errors only. Delete old ones occasionally.
- Sessions are unused, so `SESSION_DRIVER=array` writes no session files.
