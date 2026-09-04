# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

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
