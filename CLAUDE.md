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

Personal/family finance app (pt-BR UI): Lançamentos (income/expense/transfer), Contas Recorrentes, Pessoas, Contas (wallets), Categorias, Dashboard, PDF/Excel export, Usuários/Papéis/Permissões (spatie/laravel-permission), Auditoria (`App\Support\Audit`). Auth via Fortify. Frontend (since 2.0.0): **SPA with Inertia v2 + React 19 + TypeScript**, shadcn/ui (new-york) + lucide-react + Tailwind v4, dark mode, emerald accent: same base as `../controlar_coral`. There is no Livewire/Alpine/Blade UI anymore (the only Blade views are the root `resources/views/app.blade.php` and the PDF `resources/views/pdf/lancamentos.blade.php`).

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
- Frontend build: `npm run build`. Before it (and in CI-like checks): `php artisan wayfinder:generate --with-form --skip-actions -q` (generates the git-ignored `resources/js/routes`), then `npx tsc --noEmit`, `npx eslint . --quiet`, `npx prettier --check resources/js`
- Run migrations: `php artisan migrate` (production DB: preview with `--pretend` first)

## Architecture notes

- Each screen = `app/Http/Controllers/<X>Controller.php` (`index` renders `Inertia::render('<modulo>/index', ...)`; `store`/`update`/`destroy` validate with a FormRequest in `app/Http/Requests`, call `App\Support\Audit`, and return `back()->with('sucesso'|'erro', ...)`) + page `resources/js/pages/<modulo>/index.tsx`. Routes in `routes/web.php` keep the `can:<permission>` middleware; the front only hides buttons (`usePermissoes()`), the server always re-checks.
- Shared props (`HandleInertiaRequests`): `auth.user`, `auth.permissoes`, `auth.papeis`, `flash.sucesso/erro`, `versao`.
- **SPA rules (no full page reloads):** navigate with `<Link>`/`router` (plain `<a>` only for downloads and external links); filters/sort/pagination via `useFiltros` (URL holds the filters, partial reload with `only`); create/edit in `ModalFormulario` + `Formulario` (Inertia `<Form>`, full-screen on mobile); confirmations with `confirmar()` (SweetAlert2); 419/403/404/500 handled in `bootstrap/app.php` (Inertia page `erro`). When a list can switch between two props (e.g. `lancamentos` vs `grupos`), always send both keys (one `null`), or a partial reload keeps the stale one.
- Responsive pattern: table on desktop, cards on mobile, filters in a bottom Sheet on mobile (`Filtros`), floating "Novo" button (`Fab`). Reuse the components in `resources/js/components` (`campo`, `valor-input` for money, `seletor-mes`, `acoes-linha`, `lista-vazia`, ...).
- Helpers: `App\Support\Money` (pt-BR money parse/format), `App\Support\Audit` (required on every CRUD action), `App\Support\Paginacao` (per-page), `App\Support\FiltroLancamentos` (Lançamentos filters/sort/grouping, shared by the list and the PDF/Excel exports), `App\Support\Dizimo` (tithe/offering percentages; the value is always computed on the server), `App\Support\Permissoes` (Portuguese labels for `action_resource` permissions).
- Tests use PHPUnit with Feature/Unit suites under `tests/`, configured via `phpunit.xml`. Screens are tested over HTTP with `assertInertia` / `viewData('page')['props']` (`TestCase` calls `withoutVite()`).

## Versão

- Fonte única: arquivo `VERSION` na raiz (semver), lido em `config('app.version')` e mostrado no rodapé (`resources/js/components/rodape.tsx`, prop compartilhada `versao`).
- Histórico em `CHANGELOG.md`. Quem decide o número e atualiza os dois é o agente `versionador` (`.claude/agents/versionador.md`): usar ao fechar uma entrega ou correção que vai para produção.
- **Fechar uma versão = versionador → documentador → commit.** Assim que o `versionador` terminar, chame o agente `documentador` (`.claude/agents/documentador.md`), que ajusta `README.md` e `docs/` ao que mudou. Depois, faça um único commit `Versão X.Y.Z` com o trabalho dos dois, só com autorização do usuário. Um agente não consegue chamar outro: quem encadeia é a sessão principal.

## Documentação

- Índice no `README.md`. Em `docs/`:
  - guias de uso em pt-BR para a família (`guia-*.md`);
  - referência técnica: `modelo-de-dados.md` e `implantacao.md` (deploy, backup, rollback, acesso pelo celular).
- Ao mudar uma tela, regra de negócio, tabela ou o processo de deploy, atualize o documento correspondente no mesmo commit. Os guias usam os mesmos nomes de botões e campos da tela. O agente `documentador` faz essa conferência ao fechar cada versão.

## Visual e UX

- A identidade visual e as regras de UX/UI estão no agente `web-designer` (`.claude/agents/web-designer.md`): shadcn/ui new-york, acento esmeralda, cores fixas de dinheiro, mobile first, claro e escuro.
- Chame o `web-designer` sempre que uma tela for criada ou alterada, antes do commit, e quando o usuário pedir uma revisão de visual, um layout, um logo, ícones, imagens ou outra peça da identidade. Ele revisa, corrige e roda as checagens do front, mas não faz commit.
- Na criação, ele apresenta 2 ou 3 direções com mockups e capturas de tela, feitas com o Chrome sem janela. Mudança de identidade (logo, cores, tipografia, layout de uma tela inteira) só é aplicada depois que o usuário escolher.
- Onde ficam as peças:
  - fontes da marca em `design/marca/`;
  - propostas em `design/propostas/`;
  - arquivos servidos (favicon e ícones) em `public/`;
  - guia em `docs/identidade-visual.md`.

