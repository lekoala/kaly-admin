# Hand-off

Read [AGENTS.md](AGENTS.md), then this file, [SPIKE-REPORT.md](SPIKE-REPORT.md),
[docs/contracts.md](docs/contracts.md) and [docs/public-api.md](docs/public-api.md).

## Current state (2026-12-04)

- P0–P8 are complete, including the pre-0.1 simplification that removed
  no-JavaScript list fallbacks. Candidate 0.1 is **not tagged or published**;
  final maintainer review remains.
- Supported runtime: modern browsers with JavaScript enabled. Server-first, not
  JavaScript-free. The shell has one global `noscript` notice.
- Standard list: `ListDefinition` + `ListResponder` + `@admin/list` serve
  Customers, Products, Invoices and failed Tasks. Customers/Products/Invoices
  are remote paginated lists; Tasks is a local data-grid list. Remote lists
  render columns/endpoint/optional state; local lists render their rows. No
  `/grid` routes and no resource-specific list templates remain.
- Identity, tenant scope, permissions, SQL, forms and business actions stay in
  the application. There is no Resource/ORM/reflection/action executor.
- `composer test` is green: **47 tests / 342 assertions**.
- `composer catalog`: **50 documented, 47 implemented, 3 missing**
  (`U02`, `U03`, `U04`), 0 unknown/duplicate/uncatalogued.
- Dependencies: Kaly 0.18.0, kaly-tpl 0.7.0, kaly-forms 0.4.0, kaly-tests
  0.8.0, data-grid 3.12.0, Mago 1.63.2.
- `Flash` is temporary while Kaly investigates a generic feedback primitive.

## Commands

| Goal | Command |
| --- | --- |
| Install | `composer install` |
| Run the demo | `composer serve` → http://127.0.0.1:8080/admin |
| Everything CI runs | `composer test` |
| Tests only / one test | `composer test:suite` / `vendor/bin/kaly-tests --bootstrap=tests/bootstrap.php --filter='Q04'` |
| Catalog report / strict | `composer catalog` / `composer catalog:strict` |
| Cold install + external consumer | `composer verify:cold` |
| Browser harness | `cd tools/browser && npm ci && npx playwright install chromium`, then `tools/browser/run.sh` |
| Format | `composer fmt` |
| Reset demo data | delete `examples/demo/temp/demo.sqlite` |
| Publish assets | `composer demo:publish` with `APP_DEBUG=false` and `APP_ASSETS_VERSION` |

## Conventions

- PHP ^8.3, `declare(strict_types=1)` everywhere, `final`/`readonly` by default,
  English only.
- Package code `Kaly\Admin\` may depend only on Kaly/PSR (`mago guard`).
  Demo/consumer code must not leak into `src/`.
- Tests are `tests/*.test.php` returning `[test(...)]`; parameters come from
  `tests/resources.php` (one booted `DemoApp` per test, throw-away SQLite).
  Catalog scenario names are bare IDs; the catalog owns titles.
- Standard lists: define columns, filter options and row actions in the
  controller; use `ListDefinition`/`ListResponder`. Do not add a per-resource
  list page/table/grid template for an ordinary list, and do not add PHP
  search/sort/pagination controls: data-grid is the only list interaction path.
- List queries use data-grid's shape (`page`, `pageSize`, `search`,
  `sort[i][field|direction]`, `filters[f][operator|value]`). Never accept a
  client field as an SQL identifier.
- Forms: one `RequestInput` DTO is the allow-list; invalid input re-renders 422;
  never persist `InputResult::values()`.
- Every record/action request re-checks permission and tenant scope. Links and
  buttons are not authorization.
- One focused commit per milestone; update SPIKE/ROADMAP/HANDOFF with evidence.

## Traps

- `HttpContext` is `Kaly\Core\HttpContext`. `RedirectException` defaults to 307;
  use `redirectToRoute()` (303) after POST.
- Template data keys `url`, `asset`, `auth`, `csrf`, `csp`, `i18n` are reserved.
- Layouts do not see page data: pass `shell`/`current` explicitly.
- With `APP_DEBUG=false`, assets need a published version or
  `APP_ASSETS_VERSION`.
- `modules/Admin/templates/` must not exist; override one package template with
  `ViewEngine::prependPath('admin', $dir)` (tested by U05).
- kaly-forms: render with `<?= $form ?>`, never escape/raw the form object.
- data-grid: after initialization authored `th[data-field]` becomes
  `th[data-column-id]`; the internal table does not keep `data-row-key`. Browser
  assertions must use column ids, cell content and action labels.
- JavaScript is required. Do not reintroduce fallback routes, templates,
  controls or execution paths for JavaScript-disabled browsers; the global
  `noscript` notice is the only affordance.
- `ListAction` is presentation metadata. Authorization belongs in the target
  handler; the responder never executes actions.
- PDO/JSON return `mixed`; Mago needs local assertions/annotations. Remaining
  warnings are reviewed and documented, not suppressed.

## Next

1. Final maintainer review of P8 evidence and the public API inventory.
2. Decide whether to freeze/tag/publish 0.1 (explicit approval required).
3. When Kaly's generic feedback primitive is available and accepted, adopt it
   and remove the admin-specific `Flash`.
