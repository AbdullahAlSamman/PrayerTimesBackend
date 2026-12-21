# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Small Laravel 8 JSON API serving prayer times (PHP ^7.3|^8.0, MySQL). API-only: `package.json`/`webpack.mix.js` are stock scaffolding. Sanctum is installed but only used by the stock `/api/user` route.

## Commands

- Setup: `composer install && cp .env.example .env && php artisan key:generate`
- Serve: `php artisan serve`
- Tests: `php artisan test` (or `vendor/bin/phpunit`). Single test: `php artisan test --filter=ExampleTest` or `vendor/bin/phpunit tests/Feature/ExampleTest.php`. Only stock ExampleTests exist; no test DB is configured (sqlite lines in `phpunit.xml` are commented out).
- No lint script; `.styleci.yml` only (Laravel preset).

## Architecture

- All endpoints live in `routes/api.php` (auto-prefixed `/api`) and are handled by `PrayerController` via the Eloquent `Prayer` model: `GET /prayers`, `GET /prayer/{date}`, `GET /prayer/nested/{date}`.
- `show` returns the flat DB rows; `getPrayer` (`/prayer/nested/{date}`) reshapes one row into `{id, sDate, mDate, prayers: {fajer, sunrise, duhr, asr, maghrib, isha}}`.
- "Not found" returns HTTP 200 with `{response: 'No data available', success: false}`, not a 404. Keep new endpoints consistent.
- `{date}` is matched verbatim against the `sDate` column (`where('sDate', $date)`); the format is defined by the data, not validated in code.

## Gotchas

- **Schema is not in the migrations.** `database/migrations/2021_10_18_101322_create_prayers_table.php` only creates `id` + timestamps. The real columns (`sDate`, `mDate`, `fajer`, `sunrise`, `duhr`, `asr`, `maghrib`, `isha`) come from an externally loaded SQL dump (see commit "database sql file"; not tracked in git). `php artisan migrate` alone yields an unusable table.
- `.env.example` defaults to MySQL db `prayerapi`, user `root`, empty password.
- Default branch is `develop`; features are merged via merge requests (GitLab-style).
