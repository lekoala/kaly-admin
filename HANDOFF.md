# Hand-off — next implementation agent

Read in this order: [AGENTS.md](AGENTS.md) (rules) → this file → [docs/integrations.md § Verified inventory](docs/integrations.md#verified-inventory-p0-2026-12-03) (real APIs) → [SPIKE-REPORT.md](SPIKE-REPORT.md) (evidence and open decisions) → [ROADMAP.md](ROADMAP.md).

## Where things stand (2026-12-03)

- P0 done. P1 partly done: guarded admin module, shared shell, one custom page (dashboard), assets without Node.
- `composer test` is green (format, lint, analyze, guard, 8 HTTP tests). Keep it green on every commit.
- Git: local repo on `main`, two commits, **no remote**. Do not push, tag or publish without maintainer approval.

## Commands

| Goal | Command |
| --- | --- |
| Install | `composer install` |
| Run the demo | `composer serve` → http://127.0.0.1:8080/admin |
| Everything CI runs | `composer test` |
| Tests only / one test | `composer test:suite` / `vendor/bin/kaly-tests --bootstrap=tests/bootstrap.php --filter='R03'` |
| Format | `composer fmt` |
| Publish assets (prod-like run) | `composer demo:publish` (with `APP_DEBUG=false` in `examples/demo/.env.local`) |

## Conventions in this repo

- PHP ^8.3, `declare(strict_types=1)` everywhere (templates too), `final`/`readonly` by default, English only.
- Package code `Kaly\Admin\` (src/) may only depend on Kaly and PSR (`mago guard` enforces it). Demo code is `Demo\` (examples/demo/src). Never let demo concepts (users, tenants, permissions) leak into src/.
- Tests are kaly-tests files `tests/*.test.php` returning `[test(...)]`; parameters come from `tests/resources.php` (one booted `DemoApp` per test, in-memory sessions). Name tests with the acceptance ID they cover (R03, F04…). Drive real HTTP through `$demo->client`; `$demo->signInAs('alice')` and `$demo->csrfToken($path)` are the helpers.
- Demo fixtures: `alice` (editor, tenant A), `rita` (reader, tenant A), `bob` (editor, tenant B), `victor` (no admin access). Alice's name contains markup on purpose (escaping checks).
- One focused commit per milestone; update SPIKE-REPORT.md and ROADMAP.md in the same commit as the evidence.

## Traps already found

- `HttpContext` is `Kaly\Core\HttpContext`, not `Kaly\Http\…`.
- `RedirectException` defaults to 307: pass `RedirectException::OTHER_REDIRECT` after POST (or use `redirectToRoute()`, which is 303).
- Template data keys `url`, `asset`, `auth`, `csrf`, `csp`, `i18n` are reserved (Kaly throws).
- Layouts don't see page data: pass `shell`/`current` in `$v->layout('@admin/layout', [...])`.
- With `APP_DEBUG=false` any `$asset()` call fails unless `APP_ASSETS_VERSION` is set or assets were published (tests set `APP_ASSETS_VERSION=test`).
- The app's `modules/Admin/` must not get a `templates/` folder (it would replace the package's `@admin` namespace).
- kaly-forms: render with `<?= $form ?>`, never `$v->e($form)` / `$v->raw($form)`. Never persist `InputResult::values()`; use a `RequestInput` DTO as allow-list.
- data-grid with `src` throws away the server-rendered `<tbody>` and refetches on load.

## Next steps (smallest first)

1. **Finish P1.**
   - Add a second admin page so two nav links and the active state are proven. A static "Settings" placeholder is fine; its form arrives in P3.
   - Add an R02 test: mount the admin at a non-default prefix and check that every generated URL follows. Templates must never hard-code `/admin`.
   - Decide on flash messages and implement the smallest version on `SessionInterface::set()/pull()`, only if P3 needs it. A redirect target that renders a status is an alternative.
   - Document deployment of assets (publisher) in README.
2. **P2 — read-only customers resource.**
   - Use SQLite via PDO for the customers fixture: `pdo_sqlite` is available locally. Seed two tenants with look-alike rows.
   - Write the smallest query value object you can, parsed from the data-grid query-string shape (`page`, `pageSize`, `search`, `sort[i][field|direction]`, `filters[f][operator|value]`). Allowlist sort and filter keys per resource. Cap `pageSize`. Reject unknown keys with a 400.
   - One handler renders HTML: a table, GET links for sort and pagination, and a search form.
   - The same query serves `/{resource}/data` as JSON `{rows,total}`. Test Q04: the HTML and JSON routes must return the same IDs, the same order and the same total.
   - Enhancement: start **opt-in**. The plain table works alone; the data-grid page loads `@admin/vendor/data-grid/3.11.0/*`. Then decide `initialResult` vs. refetch and record the decision.
   - Add the invoices external-style fake after that, without touching the admin core.
3. **P3.** Copy kaly-demo-app's `ActualTheme` and `FormErrors` when kaly-forms is first imported, then `composer require lekoala/kaly-forms:^0.3`. Build customer edit, archive action and failed-task retry. Then the settings page form.
4. **P4.** Audit, docs, decision on create/delete.

## Working stance

The briefing is a starting point, not a contract: make the smart call, record it with its tradeoff in SPIKE-REPORT.md, and move on. Ask only before outward-facing actions (push, tag, publish, filing upstream issues).

Decisions already taken (details in SPIKE-REPORT.md):

- Deny by default is structural: `Admin::mount()` always installs identity → CSRF → `AdminGuard`.
- There is no template override layer. Pages are app templates; the shell is customized through `Shell` and CSS tokens.
- Prebuilt assets stay in the package, and only the files actually used ship.
- Upstream frictions are drafted in [docs/upstream-issues.md](docs/upstream-issues.md) and not filed.
