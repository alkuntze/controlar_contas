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

Personal/family finance app (pt-BR UI): Lançamentos (income/expense/transfer), Contas Recorrentes, Pessoas, Contas (wallets), Categorias, Dashboard, PDF/Excel export, Usuários/Papéis/Permissões (spatie/laravel-permission), Auditoria (`App\Support\Audit`). Auth via Fortify. Frontend today: Livewire 3 + Blade + Alpine + Tailwind v4. A migration to Inertia + React (SPA) is planned in a separate branch/worktree (`feat/spa-react`), following the `../controlar_coral` stack.

## Environment (Docker)

- Runs in the docker-compose at `/var/www/html/004-urnau-php-community` (project `php-community`). Container `php-community-web-1` (PHP 8.2 + nginx + Node) mounts `applications/` at `/var/www`, so this project is `/var/www/controlar_contas`. Site: http://localhost:8089 (nginx `docker/nginx/sites/controlar_contas.conf`).
- Database: PostgreSQL in `php-community-postgres-1`, database `controlar_contas` — **this is production** (see the critical rule above).
- The host PHP has no pdo_sqlite/pdo_pgsql: run every `php artisan` / `composer` / `npm` command inside the container, with the host uid so files are not owned by root:
  `docker exec -u 1000:1000 -e HOME=/tmp -w /var/www/controlar_contas php-community-web-1 php artisan ...`
- Before any risky step, back up the database (read-only): `docker exec php-community-postgres-1 pg_dump -U postgres -Fc controlar_contas > storage/backups/controlar_contas-AAAAMMDD-HHMM.dump` (`storage/backups` is git-ignored).

## Commands (inside the container, see above)

- Run tests: `docker exec -w /var/www/controlar_contas php-community-web-1 php artisan test --compact` — **without** `-u 1000:1000` (the Excel export tests write to `storage/framework/cache/laravel-excel`, owned by www-data). PHPUnit uses SQLite in-memory via `phpunit.xml` — never touches Postgres.
- Run a single test: `php artisan test --filter=TestName`
- Lint/format PHP (Pint): `./vendor/bin/pint`
- Frontend build: `npm run build`
- Run migrations: `php artisan migrate` (production DB: preview with `--pretend` first)

## Architecture notes

- Standard Laravel 12 layout. Livewire components in `app/Livewire/<Module>/{Index,Create,Edit}.php`, views in `resources/views/livewire`, layout `resources/views/components/layouts/app.blade.php`.
- Helpers: `App\Support\Money` (pt-BR money parse/format), `App\Support\Audit` (required on every CRUD action).
- Tests use PHPUnit with Feature/Unit suites under `tests/`, configured via `phpunit.xml`.

## Versão

- Fonte única: arquivo `VERSION` na raiz (semver), lido em `config('app.version')` e mostrado no rodapé (`resources/views/components/rodape.blade.php`; no React, `resources/js/components/rodape.tsx`).
- Histórico em `CHANGELOG.md`. Quem decide o número e atualiza os dois é o agente `versionador` (`.claude/agents/versionador.md`): usar ao fechar uma entrega ou correção que vai para produção.
