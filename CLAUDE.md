# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Laravel 13 backend for the Prayer Times Android app (PHP ^8.3, MySQL 8.0): a read-only JSON API plus a landing page. Deployed to free shared hosting (AwardSpace) with no SSH, so `vendor/` is uploaded by FTP and there is no Node build step.

## Commands

- Setup: `composer setup`
- Serve: `php artisan serve`
- Tests: `php artisan test` (SQLite in memory; see `phpunit.xml`). Single test: `php artisan test --filter=PrayerApiTest`.
- Style: `vendor/bin/pint`
- Local PHP is Homebrew (8.6). Run artisan quietly with `php -d display_errors=0 artisan ...` if dependency deprecations get noisy.

## Architecture

- API: `routes/api.php` (auto-prefixed `/api`, registered in `bootstrap/app.php`) -> `PrayerController` -> `Prayer` model. Endpoints: `GET /prayers`, `GET /prayer/{date}`, `GET /prayer/nested/{date}`.
- Web: `routes/web.php` serves `/` (resources/views/home.blade.php) and `/privacy`. Copy lives in `config/site.php`; CSS is hand-written in `public/css/site.css`.
- **API paths and JSON shapes are a contract with installed Android clients. Do not change them; add new endpoints instead.**
- "Not found" returns HTTP 200 with `{response: 'No data available', success: false}`, not a 404. Keep new endpoints consistent.
- `{date}` is matched verbatim against `sDate`; the format is defined by the data, not validated in code.

## Gotchas

- **The real schema comes from an external SQL dump (not in git).** Migrations only create `id` + timestamps, then add any missing prayer columns (`sDate`, `mDate`, `fajer`, `sunrise`, `duhr`, `asr`, `maghrib`, `isha`) as nullable strings. That second migration is a no-op on production; do not make it alter existing columns.
- Sanctum/auth, sessions, cache and queues are unused (`.env.example` is production-safe: debug off, daily error-only logs, array sessions, file cache, sync queue, so no extra tables are needed; set `APP_ENV=local`/`APP_DEBUG=true` for local work). The old stock `/api/user` route was removed.
- `config/site.php` values marked TODO are placeholders pending real app details; the privacy page is a draft.
- Default branch is `develop`. The remote is GitHub (`origin`), so changes go through pull requests.
- Workflow preference: after testing a change (`php artisan test`, plus `vendor/bin/pint` if PHP changed), make a git commit. Do not wait to be asked. Commit only once tests pass; do not push.
- Deploy: `.github/workflows/deploy.yml` (manual run only; target `staging` by default, `production` must be chosen explicitly) -> `scripts/build-release.sh` + `scripts/deploy-ftp.sh` (lftp; release dirs swapped by rename, `.env` and `storage/` carried over, `vendor/` reused when the hash of `composer.json`+`composer.lock` matches the live one, so the build runs composer with the autoloader unoptimized, auto-rollback). Migrations run through `POST /_deploy/migrate` (`DeployController`, bearer `DEPLOY_TOKEN`, 404 unless configured), because the host has no SSH. Keep migrations additive. See README.
