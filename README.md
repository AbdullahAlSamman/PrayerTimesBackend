# Prayer Times

Laravel 12 backend for the Prayer Times Android app: a small read-only JSON API plus a landing page.

## Requirements

- PHP 8.2 or newer (`pdo_mysql`, `mbstring`, `openssl`, `ctype`, `json`)
- MySQL
- Composer (local machine only; not needed on the server if you upload `vendor/`)

## Local setup

```bash
composer setup            # install, create .env, generate APP_KEY
# edit .env: DB_DATABASE / DB_USERNAME / DB_PASSWORD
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

1. Select PHP 8.2+ for the site in the hosting control panel.
2. Locally run `composer install --no-dev --optimize-autoloader`. The lockfile is resolved
   against PHP 8.2, so the uploaded `vendor/` runs on 8.2 and newer.
3. Upload the whole project by FTP to a folder **outside** the web root, and the contents of
   `public/` into the web root.
4. In the web root's `index.php`, change the two `__DIR__.'/../...'` paths to point at the
   uploaded project folder.
5. Create `.env` on the server from `.env.example`: `APP_ENV=production`, `APP_DEBUG=false`,
   your `APP_KEY`, the MySQL credentials and `APP_URL`. Make `storage/` and `bootstrap/cache/` writable.
6. Never leave `.env` inside the web root.
