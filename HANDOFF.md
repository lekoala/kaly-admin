# Hand-off — next implementation agent

Read in this order: [AGENTS.md](AGENTS.md) (rules) → this file → [docs/integrations.md § Verified inventory](docs/integrations.md#verified-inventory-p0-2026-12-03) (real APIs) → [SPIKE-REPORT.md](SPIKE-REPORT.md) (evidence and open decisions) → [ROADMAP.md](ROADMAP.md).

## Where things stand (2026-12-03)

- P0 done. P1 done except flash messages (deferred until P3 needs feedback): guarded admin module, shared shell, custom pages (dashboard, settings), assets without Node and deployment docs, R02 non-default prefix proven.
- P2 done: tenant-scoped customers list over SQLite; one `ListQuery` serves HTML and `/{resource}/data` JSON; allowlisted sort/filter, capped page size, Q04 parity; opt-in data-grid page; invoices external-style fake with a safe 502 path.
- `composer test` is green (format, lint, analyze, guard, 21 HTTP tests). Keep it green on every commit.
- Git: local repo on `main`, **no remote**. Do not push, tag or publish without maintainer approval.

## Commands

| Goal | Command |
| --- | --- |
| Install | `composer install` |
| Run the demo | `composer serve` → http://127.0.0.1:8080/admin |
| Everything CI runs | `composer test` |
| Tests only / one test | `composer test:suite` / `vendor/bin/kaly-tests --bootstrap=tests/bootstrap.php --filter='Q04'` |
| Format | `composer fmt` |
| Reset demo data | delete `examples/demo/temp/demo.sqlite` (reseeded on next boot) |
| Publish assets (prod-like run) | `composer demo:publish` (with `APP_DEBUG=false` in `examples/demo/.env.local`) |

## Conventions in this repo

- PHP ^8.3, `declare(strict_types=1)` everywhere (templates too), `final`/`readonly` by default, English only.
- Package code `Kaly\Admin\` (src/) may only depend on Kaly and PSR (`mago guard` enforces it). Demo code is `Demo\` (examples/demo/src). Never let demo concepts (users, tenants, permissions) leak into src/.
- Tests are kaly-tests files `tests/*.test.php` returning `[test(...)]`; parameters come from `tests/resources.php` (one booted `DemoApp` per test, in-memory sessions, throw-away SQLite file). Name tests with the acceptance ID they cover (R03, F04, Q04…). Drive real HTTP through `$demo->client`; `$demo->signInAs('alice')` and `$demo->csrfToken($path)` are the helpers. `tests/helpers.php` has `htmlRowIds()`, `jsonBody()`, `jsonRows()`, `jsonMeta()`, `jsonInt()`, `jsonRowId()`.
- Demo fixtures: `alice` (editor, tenant A), `rita` (reader, tenant A), `bob` (editor, tenant B), `victor` (no admin access). Alice's name and the customer `c-1004` contain markup on purpose (escaping checks). Customers live in SQLite; invoices are an in-memory fake that can be switched to a failing upstream with `DEMO_INVOICES_FAIL=1`.
- List queries use data-grid's shape for both transports: `page`, `pageSize`, `search`, `sort[i][field|direction]`, `filters[f][operator|value]`. Add public fields to `CustomerRepository::listSpec()` and map them in the repository; never accept a field as an SQL identifier.
- One focused commit per milestone; update SPIKE-REPORT.md and ROADMAP.md in the same commit as the evidence.

## Traps already found

- `HttpContext` is `Kaly\Core\HttpContext`, not `Kaly\Http\…`.
- `RedirectException` defaults to 307: pass `RedirectException::OTHER_REDIRECT` after POST (or use `redirectToRoute()`, which is 303).
- Template data keys `url`, `asset`, `auth`, `csrf`, `csp`, `i18n` are reserved (Kaly throws).
- Layouts don't see page data: pass `shell`/`current` in `$v->layout('@admin/layout', [...])`.
- With `APP_DEBUG=false` any `$asset()` call fails unless `APP_ASSETS_VERSION` is set or assets were published (tests set `APP_ASSETS_VERSION=test`).
- The app's `modules/Admin/` must not get a `templates/` folder (it would replace the package's `@admin` namespace).
- kaly-forms: render with `<?= $form ?>`, never `$v->e($form)` / `$v->raw($form)`. Never persist `InputResult::values()`; use a `RequestInput` DTO as allow-list.
- data-grid with `src` throws away the server-rendered `<tbody>` and refetches on load. `/customers/grid` accepts that (opt-in); it does not carry the plain page's query because `initialQuery`/`initialResult` are JS-only properties.
- `ListQuery` rejects unknown top-level keys (400). A `pageSize` above the spec maximum is clamped, but `pageSize=0`, `page=0`, oversized search and unknown sort/filter fields are 400s. An out-of-range page (eg: `page=999`) is a valid empty page, not an error.
- A filter with an empty scalar value is dropped ("All" in a select); this is intentional.
- SQLite is a demo fixture only: `Database` seeds `examples/demo/temp/demo.sqlite` when the `customers` table is empty. Tests set `DEMO_DB_PATH` to a temp file, so they never touch demo data.
- `mago.toml` raises the class-level complexity/kan thresholds (per-method stays 15) for the branchy query parser and SQL condition builder; kaly/kaly-tpl do the same.

## Next steps (smallest first)

1. **P3 — forms and domain actions.** *(P1/P2 are done; flash messages are deferred to here.)*
   - `composer require lekoala/kaly-forms:^0.3`; copy kaly-demo-app's `ActualTheme`/`FormErrors` when first imported.
   - Add customer edit (`GET /customers/{id}/edit`, `POST /customers/{id}`) with a `RequestInput` DTO allow-list, CSRF, validation, record-level authorization (tenant + `CUSTOMERS_UPDATE`) and redirect-after-success.
   - Add archive as a confirmation page + POST (`GET /customers/{id}/archive`, `POST /customers/{id}/archive`), or a POST-only confirmation page; no GET mutation.
   - Add a failed-task fixture + retry POST; record an observable state change in SQLite.
   - Add the settings form on the existing page.
   - Decide flash messages (smallest: `SessionInterface::set()/pull()`; a redirect status query is the alternative).
2. **P4.** Audit, docs, decision on create/delete.

## Working stance

The briefing is a starting point, not a contract: make the smart call, record it with its tradeoff in SPIKE-REPORT.md, and move on. Ask only before outward-facing actions (push, tag, publish, filing upstream issues).

Decisions already taken (details in SPIKE-REPORT.md):

- Deny by default is structural: `Admin::mount()` always installs identity → CSRF → `AdminGuard`.
- There is no template override layer. Pages are app templates; the shell is customized through `Shell` and CSS tokens.
- Prebuilt assets stay in the package, and only the files actually used ship.
- There is no Resource class: routes, templates, SQL and tenant scope stay in the app; the package only owns `ListQuery`/`ListSpec`/`ListPage` and the shell.
- data-grid enhancement is opt-in; the plain table is the default and needs no JS.
- Upstream frictions are drafted in [docs/upstream-issues.md](docs/upstream-issues.md) and not filed.
