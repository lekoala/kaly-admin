# Contributing

Read [AGENTS.md](AGENTS.md) first: it holds the rules that do not change
without an explicit decision. This file is the working manual.

## Commands

| Goal | Command |
| --- | --- |
| Install | `composer install` |
| Run the demo | `composer serve` → http://127.0.0.1:8080/ |
| Full gate (what CI runs) | `composer test` (Mago format/lint/analyze/guard + suite) |
| Suite only / one scenario | `composer test:suite` / `vendor/bin/kaly-tests --bootstrap=tests/bootstrap.php --id=tests/Forms.test.php::F09` (or `--filter='F0[78]'`) |
| What a change affects | `vendor/bin/kaly-tests plan --bootstrap=tests/bootstrap.php --changed`, then `vendor/bin/kaly-tests --bootstrap=tests/bootstrap.php --changed` |
| Catalog presence / strict | `composer catalog` / `composer catalog:strict` |
| Cold install + external consumer | `composer verify:cold` |
| Browser harness | see [tools/browser](tools/browser/README.md) |
| Format | `composer fmt` |
| Reset demo data | delete `examples/demo/temp/demo.sqlite` |
| Publish demo assets | `composer demo:publish` with `APP_DEBUG=false` and `APP_ASSETS_VERSION` |

Keep `composer test` green on every commit. `composer catalog` must report 0
unknown, duplicate or uncatalogued scenarios. The three missing ones (U02, U03,
U04) are covered by the browser harness and the cold-install script.

## Conventions

- PHP ^8.3, `declare(strict_types=1)`, `final`/`readonly` by default, English
  only.
- `Kaly\Admin\` may depend only on Kaly and PSR (`mago guard` enforces it).
  Demo and consumer code never leaks into `src/`.
- Tests are `tests/*.test.php` files returning `[test(...)]`. Each test gets one
  booted `DemoApp` from `tests/resources.php`, with a throw-away SQLite database.
  Another configuration is another resource type (`StaffDemoApp`,
  `FailingInvoicesDemoApp`), never a `bootWith()` inside a test. Test helpers
  are `DemoApp` methods (`body()`, `formToken()`, `newSession()`), not global
  functions.
  A test's name is a bare catalog ID, and [docs/test-catalog.md](docs/test-catalog.md)
  owns the titles and descriptions.
- Routing: ordinary admin controllers live in `modules/<Module>/src/Controller`.
  Public methods are actions, so keep helpers private. Mutations use the `Post`
  suffix. Prefer a controller/action destination to a new named route.
- Lists: declare columns, filter options and row actions in the controller and
  use `ListDefinition`/`ListResponder`. Mark the action that opens a record
  `default: true`. Never add a per-resource list template or PHP
  search/sort/pagination controls. Never accept a client field as an SQL
  identifier.
- Forms: one `RequestInput` DTO is the allow-list; one shared form definition
  takes a `FormContext` and builds through `AdminForms::post()`. A refused
  submission re-renders with the context's status (400 unmapped, 422 refused).
  Never persist `InputResult::values()`.
- Every record or action request re-checks permission and tenant scope. Links
  and buttons are not authorization.
- One focused commit per change, with the docs it affects updated in the same
  commit.

## Traps

- `HttpContext` is `Kaly\Core\HttpContext`. `RedirectException` defaults to
  307: use `redirectToRoute()` (303) for a named route, or `$ctx->urlFor(...)`
  with `RedirectException::OTHER_REDIRECT` for a controller/action.
- Templates generate controller/action URLs with Kaly's `UrlView::for()`; do
  not add a `NavView`/`ShellView` workaround.
- `Admin::mount()` leaves convention routing on. Do not reintroduce
  `withoutConventionRouting()`; an application can call it itself.
- Public controller methods are reachable actions. Audit inherited public
  methods when you change a base controller: every `AdminController` helper
  is protected. An application base controller (the demo's
  `DemoAdminController`) lives outside `modules/*/src/Controller`.
- Never keep a `FormContext`, locale, session or CSRF token in a service. Form
  definitions are shared; the context is built per request.
- Template data keys `url`, `asset`, `auth`, `csrf`, `csp`, `i18n` are
  reserved. Layouts do not see page data: pass `shell`/`current` explicitly.
- `modules/Admin/templates/` must not exist: it would be replaced by the
  package's `@admin` registration. Application pages use an explicit `@app-admin`
  namespace; override one package template with
  `ViewEngine::prependPath('admin', $dir)` (U05).
- With `APP_DEBUG=false`, assets need a published version or
  `APP_ASSETS_VERSION`.
- kaly-forms: render with `<?= $form ?>`. Never escape it or pass it to `raw()`.
- data-grid renames authored `th[data-field]` to `th[data-column-id]` after
  initialization, and the internal table drops `data-row-key`. Browser
  assertions use column ids, cell content and action labels.
- Shell JavaScript is split. Actual's runtime owns flyout, dialog/drawer,
  `command`/`commandfor` and the status bar. `assets/admin.js` only adds the
  theme choice, the palette, flash → status bar, date localization and drawer
  close. Do not re-implement an Actual behaviour there.
- The palette reads the sidebar links, which the server has already filtered by
  permission, and the current page's header actions. Put a page's primary links
  in `@admin/_page-header` actions to make them commands.
- Icons come from the sprite only. Add the Tabler name to
  `tools/icons/icons.txt`, run `tools/icons/build-sprite.php` on an extracted
  `@tabler/icons` package and commit the regenerated `icons.svg`.
- Package text goes through the `admin` catalog (`$i18n->translate($id, domain:
  'admin')`), never a literal in a template. Add each key to every
  `lang/admin.*.php`; U06.catalogs fails otherwise. data-grid's own labels are
  the `grid.*` keys, passed in a `<script data-labels>` block, not an attribute.
- Render instants through `@admin/_time` (data-grid `datetime` columns follow
  the same rule). Never print raw ISO strings.
- Status colours come from the vocabulary in `admin.css`, never from per-page
  classes.
- The browser harness clicks hidden radio inputs (demo sign-in) through their
  label.
- Git does not track empty directories. A directory an example needs at boot,
  such as the external consumer's `templates/`, has a `.gitkeep`.
  `verify:cold` copies only what a clone would contain, and it prints the
  server logs and the failing response.
- PDO/JSON return `mixed`, so Mago needs local assertions or `@var`
  annotations. The remaining warnings are reviewed, not suppressed.

## Releasing 0.1.0

Nothing is pushed, tagged or published without the maintainer's approval.

1. Run `composer test`, `composer catalog`, `composer verify:cold` and
   `tools/browser/run.sh` with `CONSUMER_URL`.
2. Have the maintainer review [docs/public-api.md](docs/public-api.md).
3. Date the [CHANGELOG](CHANGELOG.md) entry, then tag it.

## Later, only when justified

| Candidate | Trigger |
| --- | --- |
| Record search in the palette | A real need; it requires an application endpoint per resource |
| Bulk actions | A real workflow on several records, with an explicit bounded selection |
| Related lists / export | Two real use cases, reusing the list/query boundary |
| Background actions | A real slow operation, authorized at execution |
| Public admin API / MCP | Real consumers and a separate threat model |
| Localized enumeration labels in remote lists | data-grid lets a cell template show a label other than the raw value |
| A language switch in the account menu | A real application needs it in the shell rather than on its own pages |
