# Hand-off

Read [AGENTS.md](AGENTS.md), then this file, [SPIKE-REPORT.md](SPIKE-REPORT.md),
[docs/contracts.md](docs/contracts.md) and [docs/public-api.md](docs/public-api.md).

## Current state (2026-12-04)

- P0–P8 are complete, including the pre-0.1 simplification that removed
  no-JavaScript list fallbacks and the convention-first routing migration.
  Candidate 0.1 is **not tagged or published**; final maintainer review remains.
- Supported runtime: modern browsers with JavaScript enabled. Server-first, not
  JavaScript-free. The shell has one global `noscript` notice.
- UX pass (2026-12-04): grouped sidebar with sprite icons, drawer below 64rem,
  account flyout (theme light/dark/system + sign-out), Ctrl/⌘ K command
  palette, success flash in Actual's status bar, shared `@admin/_page-header`,
  localized `@admin/_time`, status-badge vocabulary, data-grid `format`/`align`
  on `ListColumn`, a real tenant-scoped dashboard and a profile-card sign-in.
  Actual's JS runtime is loaded again (flyout, dialog/drawer, commands, status).
- Routing: ordinary admin pages use Kaly's native convention routing.
  `Admin::mount()` no longer disables it. Demo controllers live in
  `examples/demo/modules/Admin/src/Controller` under `Admin\Controller`;
  mutations use `Post` suffixes. Explicit routes remain an escape hatch.
- Standard list: `ListDefinition` + `ListResponder` + `@admin/list` serve
  Customers, Products, Invoices and failed Tasks. Customers/Products/Invoices
  are remote paginated lists; Tasks is a local data-grid list. Remote lists
  render columns/endpoint/optional state; local lists render their rows. No
  `/grid` routes and no resource-specific list templates remain.
- Navigation keys (`dashboard`, `customers`, …) are stable section identities,
  independent from route names. `NavItem`, `Shell::$logoutRoute`,
  `AdminGuard::$loginRoute` and `ListDefinition::$endpoint` accept a named
  route or a controller/action pair.
- Identity, tenant scope, permissions, SQL, forms and business actions stay in
  the application. There is no Resource/ORM/reflection/action executor.
- `composer test` is green: **51 tests / 384 assertions**. `tools/browser/run.sh`
  is green (palette, theme, toast and drawer included).
- `composer catalog`: **54 documented, 51 implemented, 3 missing**
  (`U02`, `U03`, `U04`), 0 unknown/duplicate/uncatalogued.
- Dependencies: Kaly 0.18.0 plus the staged upstream `UrlView::for()` addition,
  kaly-tpl 0.7.0, kaly-forms 0.4.0, kaly-tests 0.8.0, data-grid 3.12.0,
  Mago 1.63.2.
- `composer verify:cold` is **blocked** until Kaly releases `UrlView::for()`:
  a cold install resolves 0.18.0 without it. The demo and external consumer
  pass locally with the patched Kaly source.
- `Flash` is temporary while Kaly investigates a generic feedback primitive.

## Commands

| Goal | Command |
| --- | --- |
| Install | `composer install` |
| Run the demo | `composer serve` → http://127.0.0.1:8080/ (sign in), then `/admin` |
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
- Routing: put ordinary admin controllers in `modules/<Module>/src/Controller`
  under `<Module>\Controller`. Public methods are actions; keep helpers
  private/protected. Use `Post` suffixes for mutations and bare names for
  GET/HEAD. Prefer a controller/action destination over a new named route.
- Standard lists: define columns, filter options and row actions in the
  controller; use `ListDefinition`/`ListResponder`. Mark the record-opening
  action `default: true`; data-grid then uses it for a row click (`rowClick:
  "action"`). `nav` is a stable section
  key shared with `NavItem::$key`; `endpoint` may be a route name or a
  controller/action pair. Do not add a per-resource list page/table/grid
  template for an ordinary list, and do not add PHP search/sort/pagination
  controls: data-grid is the only list interaction path.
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
  use `redirectToRoute()` (303) for a named route, or `$ctx->urlFor(...)` with
  `RedirectException::OTHER_REDIRECT` for a controller/action destination.
- `UrlView::for()` is required in templates; it is the staged upstream Kaly
  addition, not a package shim. Do not add a `NavView`/`ShellView` workaround.
- `Admin::mount()` leaves convention routing enabled. Do not reintroduce
  `withoutConventionRouting()`; an application can call it explicitly.
- Public controller methods are reachable actions under convention routing.
  Audit inherited public methods when changing a base controller.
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
- Shell JavaScript is split: Actual's runtime owns flyout, dialog/drawer,
  `command`/`commandfor` and the status bar; `assets/admin.js` only adds the
  theme choice, the palette, flash → status bar, date localization and drawer
  close. Do not re-implement an Actual behavior there.
- The palette reads the sidebar links (already permission-filtered by the
  server) and `.admin-page-actions a[href]` of the current page. Put a page's
  primary links in `@admin/_page-header` actions and they become commands.
- Icons come from the sprite only. Add the Tabler name to
  `tools/icons/icons.txt`, run `tools/icons/build-sprite.php` on an extracted
  `@tabler/icons` package and commit the regenerated `icons.svg`.
- Instants render through `@admin/_time` (server UTC fallback, browser
  locale/zone via `admin.js`), the same rule as data-grid `datetime` columns.
  Do not print raw ISO strings in pages.
- Status colours come from the vocabulary in `admin.css`
  (`td[data-value] .badge`, `.badge[data-value]`), not from per-page classes.
- Hidden radio inputs (demo sign-in) are clicked through their label in the
  browser harness; Playwright refuses to click the covered input.
- JavaScript is required. Do not reintroduce fallback routes, templates,
  controls or execution paths for JavaScript-disabled browsers; the global
  `noscript` notice is the only affordance.
- `ListAction` is presentation metadata. Authorization belongs in the target
  handler; the responder never executes actions.
- PDO/JSON return `mixed`; Mago needs local assertions/annotations. Remaining
  warnings are reviewed and documented, not suppressed.

## Next

1. Release Kaly with `UrlView::for()`, bump the package constraint and rerun
   `composer verify:cold`.
2. Final maintainer review of P8 evidence, convention routing and the public API
   inventory.
3. Decide whether to freeze/tag/publish 0.1 (explicit approval required).
4. When Kaly's generic feedback primitive is available and accepted, adopt it
   and remove the admin-specific `Flash`.
