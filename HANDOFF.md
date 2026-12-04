# Hand-off — next implementation agent

Read in this order: [AGENTS.md](AGENTS.md) (rules) → this file → [docs/integrations.md § Verified inventory](docs/integrations.md#verified-inventory-p0-2026-12-03) (real APIs) → [SPIKE-REPORT.md](SPIKE-REPORT.md) (evidence and open decisions) → [ROADMAP.md](ROADMAP.md).

## Where things stand (2026-12-04)

- P0/P1 done: guarded admin module, shared shell, custom pages (dashboard, settings), assets without Node and deployment docs, R02 non-default prefix proven. Flash arrived with P3.
- P2 done: tenant-scoped customers list over SQLite; one `ListQuery` serves HTML and `/{resource}/data` JSON; allowlisted sort/filter, capped page size, Q04 parity; data-grid standard list that starts from an optional server-rendered `data-state` block; invoices external-style fake with a safe 502 path.
- P3 done: customer detail/edit with kaly-forms + Kaly CSRF/InputMapper, archive with confirmation, failed-task retry, settings form, package `Flash`. Record-level permission and tenant scoping are checked in every handler.
- P4 done: adopter guide, architecture/contract docs and audit fixes. Candidate 0.1, **not tagged or published**.
- P5 done: a second ordinary resource (Products) with list/search/filter/sort, shared create/edit form, detail, deactivate confirmation, nav and separate create/update/deactivate permissions. Create is app-owned with DB-enforced per-tenant SKU uniqueness. Absolute budget and duplication are in `docs/p5-productivity.md`: **no Resource class**. No third resource. Delete remains absent.
- P6a/P6b done: a Markdown test catalog (`docs/test-catalog.md`) with identifier-only PHP tests and **native** kaly-tests 0.8.0 completeness reporting (`composer catalog`). It reports 49 documented, 46 implemented, 3 missing (U02/U03/U04), no unknown/duplicate references and no uncatalogued definitions. The 6a app comparator (844 lines) was removed after parity; no production `src/` change.
- P7 done: one standard list responder/template now serves Customers, Products, Invoices and failed Tasks. `/customers/grid`, `/products/grid` and eight list templates are gone; row actions, filters and data-grid state are explicit PHP. App list code dropped to 512 lines with 490 shared package lines; the tradeoff is recorded in `docs/p7-productivity.md`. No Resource/reflection/ORM.
- `composer test` is green (format, lint, analyze, guard, 46 tests / 341 assertions). Keep it green on every commit.
- Dependencies updated to Kaly 0.18.0, kaly-tpl 0.7.0, kaly-forms 0.4.0, kaly-tests 0.8.0, data-grid 3.12.0 and mago 1.63.2. The demo uses `App::addAssetSource()` and kaly-forms `ActualProfile`; the copied `Demo\Forms\ActualTheme` is gone.
- Git: local repo on `main`, **no remote**. Do not push, tag or publish without maintainer approval.

## Commands

| Goal | Command |
| --- | --- |
| Install | `composer install` |
| Run the demo | `composer serve` → http://127.0.0.1:8080/admin |
| Everything CI runs | `composer test` |
| Tests only / one test | `composer test:suite` / `vendor/bin/kaly-tests --bootstrap=tests/bootstrap.php --filter='Q04'` |
| Catalog report / strict | `composer catalog` (report-only) / `composer catalog:strict` (fails on missing scenarios) |
| Format | `composer fmt` |
| Reset demo data | delete `examples/demo/temp/demo.sqlite` (reseeded on next boot) |
| Publish assets (prod-like run) | `composer demo:publish` (with `APP_DEBUG=false` in `examples/demo/.env.local`) |

## Conventions in this repo

- PHP ^8.3, `declare(strict_types=1)` everywhere (templates too), `final`/`readonly` by default, English only.
- Package code `Kaly\Admin\` (src/) may only depend on Kaly and PSR (`mago guard` enforces it). Demo code is `Demo\` (examples/demo/src). Never let demo concepts (users, tenants, permissions) leak into src/.
- Tests are kaly-tests files `tests/*.test.php` returning `[test(...)]`; parameters come from `tests/resources.php` (one booted `DemoApp` per test, in-memory sessions, throw-away SQLite file). Name tests with the catalog scenario ID they implement, identifier only (`Q04`, `U01.plain`); the catalog owns the title. kaly-tests validates catalog references during discovery and `composer catalog` checks global completeness. Drive real HTTP through `$demo->client`; `$demo->signInAs('alice')` and `$demo->csrfToken($path)` are the helpers. `tests/helpers.php` has `htmlRowIds()`, `jsonBody()`, `jsonRows()`, `jsonMeta()`, `jsonInt()`, `jsonRowId()`.
- Demo fixtures: `alice` (editor, tenant A), `nina` (product creator only, tenant A), `rita` (reader, tenant A), `bob` (editor, tenant B), `victor` (no admin access). Alice/Bob have `CUSTOMERS_UPDATE`, `PRODUCTS_CREATE`, `PRODUCTS_UPDATE`, `PRODUCTS_DEACTIVATE`, `TASKS_RETRY`, `SETTINGS_UPDATE`; Nina has only `PRODUCTS_CREATE` beyond `ADMIN_ACCESS`; Rita has only `ADMIN_ACCESS`. Alice's name and the customer `c-1004` contain markup on purpose (escaping checks). Customers, products, tasks and settings live in SQLite; invoices are an in-memory fake that can be switched to a failing upstream with `DEMO_INVOICES_FAIL=1`.
- List queries use data-grid's shape for both transports: `page`, `pageSize`, `search`, `sort[i][field|direction]`, `filters[f][operator|value]`. Add public fields to `CustomerRepository::listSpec()` / `ProductRepository::listSpec()` and map them in the repository; never accept a field as an SQL identifier.
- Standard lists use `Kaly\Admin\List\ListDefinition` + `ListResponder` and the package `@admin/list` template. Define columns, filter options and row actions in the controller; the application still loads rows, enforces tenant/permissions and owns custom cell templates. Do not add a resource-specific list page/table/grid template for an ordinary list. `ListAction` hrefs are real URLs; never add a generic action executor.
- Forms: every form has a `RequestInput` DTO (the only allow-list), `ValidatableInput` rules, and a presentation class (`CustomerForm`, `ProductForm`, `SettingsForm`) built on `FormFactory`/`Fields`. `ProductForm::build()` serves both create and edit. Use `InputMapperInterface::mapResult()` and re-render with 422 + `FormErrors` (a 400 from `status()` is intentionally shown as 422 for forms). Never persist `InputResult::values()`.
- Record-level authorization is per handler: check the permission, then look the record up with the tenant in the WHERE clause; return 404 for a foreign id, 403 for a missing permission.
- Redirect after POST with `redirectToRoute()` (303); flash messages use `new Flash($this->ctx()->session())` and are passed to the layout as `messages`.
- One focused commit per milestone; update SPIKE-REPORT.md and ROADMAP.md in the same commit as the evidence.

## Traps already found

- `HttpContext` is `Kaly\Core\HttpContext`, not `Kaly\Http\…`.
- `RedirectException` defaults to 307: pass `RedirectException::OTHER_REDIRECT` after POST (or use `redirectToRoute()`, which is 303).
- Template data keys `url`, `asset`, `auth`, `csrf`, `csp`, `i18n` are reserved (Kaly throws).
- Layouts don't see page data: pass `shell`/`current` in `$v->layout('@admin/layout', [...])`.
- With `APP_DEBUG=false` any `$asset()` call fails unless `APP_ASSETS_VERSION` is set or assets were published (tests set `APP_ASSETS_VERSION=test`).
- The app's `modules/Admin/` must not get a `templates/` folder (module auto-discovery uses `addPath()`, replacing the package's `@admin` namespace). For a single override, call `ViewEngine::prependPath('admin', $dir)` explicitly (kaly-tpl 0.7).
- kaly-forms: render with `<?= $form ?>`, never `$v->e($form)` / `$v->raw($form)`. Never persist `InputResult::values()`; use a `RequestInput` DTO as allow-list.
- data-grid 3.12.0 starts from the child `<script type="application/json" data-state>` block. Build it from the same `ListPage::toInitialState($meta)` and encode with `JSON_HEX_TAG`; `initialQuery` must use the canonical structured filter form. Without the block, `src` refetches and discards the server rows. A malformed block silently falls back to a fetch.
- `ListQuery` rejects unknown top-level keys (400). A `pageSize` above the spec maximum is clamped, but `pageSize=0`, `page=0`, oversized search and unknown sort/filter fields are 400s. An out-of-range page (eg: `page=999`) is a valid empty page, not an error.
- A filter with an empty scalar value is dropped ("All" in a select); this is intentional.
- SQLite is a demo fixture only: `Database` seeds `examples/demo/temp/demo.sqlite` when the `customers` table is empty. Tests set `DEMO_DB_PATH` to a temp file, so they never touch demo data.
- `mago.toml` raises the class-level complexity/kan thresholds (per-method stays 15) for the branchy query parser and SQL condition builder; kaly/kaly-tpl do the same. `prefer-static-closure` is a warning, so closures that do not use `$this` must be `static`.
- kaly-forms' `InputMapper` returns 400 when a required field is missing. Form controllers deliberately re-render any invalid mapping as 422 so the user gets field errors; use `InputResult::validation()` for the messages.
- kaly-forms 0.4 ships `Kaly\Forms\Theme\ActualTheme` / `ActualProfile`; bind one `FormFactory` with `ActualProfile::create()`. `FormErrors` (validation → `FormError`) remains app code. Do not render a form with `$v->e($form)` or `$v->raw($form)` (`<?= $form ?>` only).
- kaly-forms' submit button sends its name/value (`save=1`) in the body; the DTO ignores it. Extra fields are ignored by design; do not use `InputResult::values()` for persistence.
- Flash messages are one-shot (session `pull`); a second GET must not show them. Tests assert both.
- PDO returns `mixed`; Mago needs `/** @var ... */` annotations around `fetch()`/`fetchAll()` and around test JSON helpers (`tests/helpers.php`).
- Product SKU uniqueness is **per tenant** (`UNIQUE (tenant, sku)`). Do not add a check-then-insert pre-check: `ProductRepository` catches the real unique violation and throws `DuplicateSkuException`, and the controller re-renders 422 with a `FormError` on `sku`. The same path covers concurrent inserts/updates.
- `products:new` is the GET form; `products:create` is the POST action. Do not reuse one route name for both.
- The P5 comparison is reproducible from `docs/p5-productivity.md`; do not "simplify" by adding a `ListController`/Resource abstraction without re-measuring.
- Catalog test names are bare IDs. A title (`Q04: ...`) or a combined reference (`R03/R04`) is rejected by kaly-tests and reported by `composer catalog`; split or choose the scenario that matches the behavior. Renaming tests to IDs changed `file::name` identities, so old failure-history/evidence keys do not match. Changing a canonical title does **not** change identities or history.
- After data-grid initializes, authored `<th data-field>` becomes internal `th[data-column-id]`; browser tests must target `data-column-id`, not `data-field`. The table is rewritten and row `data-row-key` is not preserved in the internal DOM, so assert cell content or action labels rather than those attributes.

## Next steps (smallest first)

1. **P8 release validation.**
   - Automate cold installation and production asset publication; validate a minimal external consumer without dev dependencies.
   - Add a dev-only browser harness for U02/U03 (data-grid load/sort/filter/paging, narrow viewport, keyboard/focus); keep it out of the app runtime and normal install.
   - Verify template overrides after Kaly boot; run `--prefer-lowest` and `composer validate --strict`; check catalog consistency and distinguish automated from manual evidence.
   - Review remaining Mago warnings, publish an explicit public API inventory and a minimal getting-started recipe.
   - Only with maintainer approval: freeze `Admin`, `AdminGuard`, `Shell`/`NavItem`, `List*`, `Flash`, then tag/publish 0.1. Do not push/tag/publish otherwise.
2. **List layer is settled for 0.1.** Standard lists are validated on four surfaces; do not add a third resource or a Resource abstraction. Revisit only with a real adopter need, using `docs/p7-productivity.md` as the baseline.
3. **Phase 6b is adopted (kaly-tests 0.8.0).** `composer catalog` is now the native `--catalog-check`; keep it green and `composer catalog:strict` red only for U02/U03/U04 until those are implemented. Do not reintroduce an application Markdown parser, plan diff or completeness gate. Execution-status columns and evidence fingerprinting remain deferred.
4. **Post-0.1 candidates, only with a real need.** Delete with retention semantics; related lists; export; background actions. Create is now demonstrated as app code (Products), not as a package contract. The roadmap's "Later" table lists the triggers.

## Working stance

The briefing is a starting point, not a contract: make the smart call, record it with its tradeoff in SPIKE-REPORT.md, and move on. Ask only before outward-facing actions (push, tag, publish, filing upstream issues).

Decisions already taken (details in SPIKE-REPORT.md):

- Deny by default is structural: `Admin::mount()` always installs identity → CSRF → `AdminGuard`.
- The package owns `@admin`; an app can override one template with `ViewEngine::prependPath('admin', $dir)` (kaly-tpl 0.7). Pages remain app templates; the shell is customized through `Shell` and CSS tokens.
- Prebuilt assets stay in the package, and only the files actually used ship.
- There is no Resource class: routes, SQL, business operations and custom cell templates stay in the app; the package owns the list query, the standard `ListDefinition`/`ListResponder` boundary, the `@admin/list` template and the shell.
- data-grid is the standard list enhancement: server-rendered table, optional `data-state`, native search/sort/filter/pagination, and a `noscript` fallback. No bespoke `/grid` route.
- kaly-forms owns presentation; the app binds the shipped `ActualProfile` and keeps a `RequestInput` DTO as the input allow-list. No second form renderer, no generic form schema.
- `Flash` is the only package addition for feedback: a tiny session store, no query-string status and no new Kaly primitive.
- P5/P7: **no Resource class**. The list responder was prototyped on four surfaces and promoted; the total list code is roughly neutral (+35 lines), while per-resource templates disappear. Create stays app-owned; delete stays absent.
- Upstream frictions are drafted in [docs/upstream-issues.md](docs/upstream-issues.md) and not filed.
