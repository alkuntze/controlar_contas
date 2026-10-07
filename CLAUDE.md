# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## ⚠️ CRITICAL: this app runs in production, on the real database — no safety net

`php artisan tinker` (and any other `artisan`/raw SQL command run via `docker exec` in this project) connects to the **same real Postgres database** the user is actively using as production (`controlar_contas` on `php-community-postgres-1`). There is no separate sandbox/staging database for ad-hoc debugging. This already caused one real incident: a `tinker` session ran `Model::query()->delete()` to "reset" data for a manual calculation check, which (via `SoftDeletes`) silently marked 126 real transactions and 20 real accounts as deleted — the user saw an empty app and thought all data was lost.

**Rules, no exceptions:**
- **Never** run `delete()`, `forceDelete()`, `truncate()`, `update()` with a broad/unscoped `where`, `migrate:fresh`, `migrate:refresh`, `db:wipe`, or any other mutating command against this database to "set up" or "clean up" data for manual verification — not in `tinker`, not via `php artisan`, not via raw SQL.
- To manually verify behavior (e.g. "does this calculation come out right with real data?"), **read-only queries only** against the real data, or exercise the code through the actual app in the browser. If you need to create/mutate data to check something, write it as a **Feature test** (`RefreshDatabase`, `tests/Feature/...`) — it runs against the isolated SQLite in-memory test database and is automatically rolled back. This is true even for a "just this once" quick check.
- If a manual mutation against the real DB is genuinely unavoidable (e.g. the data-corruption fix itself), scope every statement as tightly as possible (explicit `WHERE id IN (...)`, never a bare `delete()`/`update()` on a whole table), wrap it in an explicit SQL transaction, and show the user exactly what will change *before* running it.
- Schema/model changes that could interact with `SoftDeletes` (any `Model::query()->delete()`-shaped call) deserve extra caution in this codebase specifically, since most domain models (`Transaction`, `Account`, etc.) use soft deletes — a "delete" here is reversible in theory but invisible in the UI, which is exactly what caused the incident.

## Project state

This is a stock Laravel 12 skeleton (`laravel/laravel`) — not yet customized. There are no models, controllers, migrations, or routes beyond the framework defaults (`App\Models\User`, the default users/cache/jobs migrations, and a single `/` route returning the welcome view). Treat any described "architecture" as the standard Laravel structure until real domain code (e.g. contas/accounts features implied by the app name "controlar_contas") is added.

## Commands

Run all PHP commands via `php artisan` / `composer` from the project root (no Docker/Sail in use — plain PHP).

- Install PHP deps: `composer install`
- Install JS deps: `npm install`
- Run full dev stack (server + queue listener + log tailer + vite): `composer run dev`
- Serve only: `php artisan serve`
- Frontend dev server: `npm run dev`
- Frontend build: `npm run build`
- Run tests: `php artisan test` (or `./vendor/bin/phpunit`)
- Run a single test: `php artisan test --filter=TestName` or `./vendor/bin/phpunit --filter=TestName tests/Path/To/FileTest.php`
- Lint/format PHP (Pint): `./vendor/bin/pint`
- Tinker REPL: `php artisan tinker`
- Run migrations: `php artisan migrate`

## Architecture notes

- Standard Laravel 12 layout: `app/Http/Controllers`, `app/Models`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php` (app/middleware/exception config), `routes/web.php` + `routes/console.php`.
- Database: SQLite at `database/database.sqlite` (see `config/database.php` / `.env`).
- Frontend build tooling: Vite + Tailwind CSS v4 (`resources/css/app.css`, `resources/js/app.js`, `vite.config.js`), no JS framework (React/Vue) installed yet.
- Tests use PHPUnit with Feature/Unit suites under `tests/`, configured via `phpunit.xml`.
