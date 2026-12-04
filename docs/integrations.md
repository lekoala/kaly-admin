# Integration inventory and preflight

**P0 status (2026-12-03):** the inventory below was verified against Packagist releases and local checkouts; see [Verified inventory](#verified-inventory-p0-2026-12-03). The original preflight table is kept for reference. Pin only versions actually exercised. Inspect actual source, README, test examples, composer/package metadata and changelogs. Prefer tagged releases unless a specific unreleased fix is justified.

## Dependency update (2026-12-04)

| Component | P0 | Now | What changed for this repo |
| --- | --- | --- | --- |
| Kaly | 0.17.1 | **0.18.0 + staged `UrlView::for()`** | `App::addAssetSource()` / `AssetSources::with()` contribute a namespace additively. The demo calls `addAssetSource(Admin::NAMESPACE, Admin::assetsDir())` instead of rebinding the complete list. The convention-routing migration additionally requires the additive `UrlView::for()` method (committed upstream locally; release pending). |
| kaly-tpl | 0.6.2 | **0.7.0** | Ordered paths per namespace: `prependPath()` for application overrides, `appendPath()` for fallbacks; fallback applies only to missing files. The package keeps `setPath('admin', …)`; an app can now override one template without copying the namespace. |
| kaly-forms | 0.3.0 | **0.4.0** | `Kaly\Forms\Theme\ActualTheme` and `ActualProfile` ship in the package. The demo binds `ActualProfile::create()` and the copied `Demo\Forms\ActualTheme` was deleted. |
| kaly-tests | 0.6.0 | **0.8.0** | Evidence/observability options (`--events`, `--progress`, file dependencies, `--id`) plus optional Markdown catalogs: `--catalog=FILE`, `--catalog-check`, `--require-complete`, canonical titles in text/plan/run JSON and a `kind: "catalog"` report. The `test()`/`expect()` API used here is unchanged; the app comparator was removed. |
| data-grid | 3.11.0 | **3.12.0** | Declarative `<table>` drives columns/cells/actions; `<script type="application/json" data-state>` declares `initialQuery`/`initialResult` and skips the first fetch; server `row.$actions` and `meta.actions` are supported. The standard list template uses all four. |
| mago | 1.62.0 | **1.63.2** | Config version 1.63; the analyzer's new error code is fixed and `prefer-static-closure` is enforced at warning level. |

One upstream dependency is staged rather than released: `UrlView::for()` is
committed in the local Kaly checkout and is required for controller/action
destinations in templates. Until a Kaly release includes it, `composer
verify:cold` installs 0.18.0 and the external consumer fails at runtime; the
demo and consumer pass locally with the patched Kaly source. A dev-only
Playwright harness covers the data-grid interactions, narrow viewport and
keyboard focus; U02/U03 remain browser-harness evidence rather than PHP catalog
definitions.

| Component | Starting point | Verify before implementing |
| --- | --- | --- |
| Kaly | https://github.com/lekoala/kaly | Route groups, URL generation, middleware, request/response, authorization/session/CSRF facilities, module conventions |
| kaly-di | https://github.com/lekoala/kaly-di | Explicit service registration, definitions/merging and lifetimes; avoid collection machinery unless already available |
| kaly-forms | https://github.com/lekoala/kaly-forms | Definition reuse, initial values, binding, validation, errors, safe field allowlists, existing Actual CSS integration |
| Template integration | Start from Kaly's docs and examples | Actual available renderer/locator, template namespaces or override mechanism, autoescaping and safe output |
| Actual CSS | https://github.com/lekoala/actual-css | Current app/admin shell, forms and tables, responsive navigation, distribution assets, JS enhancements, theme API |
| data-grid | https://github.com/lekoala/data-grid | Exact remote data source protocol, query/result shapes, filters and operators, row keys/actions, safe formatter behavior, declarative table adoption and lifecycle |
| kaly-tests | https://github.com/lekoala/kaly-tests | Current HTTP and assertions conventions, suitable fixtures, test isolation |
| kaly-tasks | https://github.com/lekoala/kaly-tasks | Future integration only; no dependency needed for fixture retry |
| baresheet | https://github.com/lekoala/baresheet | Future export only; no dependency in spike |

## Evidence to collect

For each required component record tag/commit, PHP/JS version constraints, exact relevant symbols, tested example, license/distribution considerations and blockers. Keep direct dependencies limited to those imported by the admin package, and distinguish runtime Composer dependencies, frontend distribution assets and demo/test dependencies. Do not add a transitive component just to advertise the ecosystem.

### Highest-risk integration: data-grid

Remote mode adopts the authored `th[data-field]` columns and loads from `src`; `data-state` avoids the first duplicate request. The request shape, filter/search representation, multi-column sort and total semantics are recorded above and exercised by Q01–Q07 and the browser harness. kaly-admin does not maintain a server-rendered fallback list: data-grid is the only list interaction engine, and the supported runtime requires JavaScript. Browser history/back and URL synchronization remain application concerns; do not implement a general router in JS or fork data-grid.

### Forms and templates

Verify that a pre-existing application form is rendered with Actual CSS and can be bound/validated without a parallel schema. Ensure labels, errors, native selects, radios and checkbox groups work with the current renderer. If a missing capability is genuinely upstream, isolate a minimal reproducer; prefer an existing renderer extension or a small upstream fix to a second form renderer. Verify attribute and text escaping, and avoid raw HTML unless explicitly trusted.

### References for product direction

- https://kinetis.dev/blog/posts/kinetis-vector-1-0.html — inspiration: resources shared across UI/REST/MCP; do not adopt the entire stack.
- SilverStripe ModelAdmin — inspiration: straightforward registration and productive list/form workflow; do not reproduce the CMS/ORM coupling.
- Actual CSS Admini demo (locate in the current repository) — starting point for the visual shell; avoid custom admin-only components.


---

## Verified inventory (P0, 2026-12-03)

Sources: Packagist/npm releases installed in this repo, local checkouts under `~/webroot` (kaly `2505a00` = 0.17.1, kaly-di 0.6.1, kaly-tpl, kaly-tests 0.6.0, data-grid, actual-css) and the installed kaly-forms 0.3.0 in `kaly-demo-app/vendor` (no local clone; the dist has no docs/tests). "Exercised" means used by code or tests in this repo.

| Component | Version | Kind | Exercised | Notes |
| --- | --- | --- | --- | --- |
| lekoala/kaly | 0.17.1 | runtime | yes | PHP ^8.3; requires kaly-di ^0.6, kaly-contracts ^1.2 |
| lekoala/kaly-di | 0.6.1 | runtime | yes | `Definitions::callback/rebind/set/bind` |
| lekoala/kaly-contracts | 1.2.0 | runtime | yes | `Kaly\View\RendererInterface`, `TemplatePathRegistryInterface` |
| lekoala/kaly-tpl | 0.6.2 | runtime (templates) | yes | local checkout is 0.6.1; 0.6.2 only adds docblock tooling |
| lekoala/kaly-forms | 0.3.0 | runtime | yes | customer edit + settings form; `ActualTheme`/`FormErrors` copied from kaly-demo-app into `Demo\Forms` (not shipped by the package) |
| lekoala/kaly-tests | 0.6.0 | dev | yes | own runner, no PHPUnit |
| carthage-software/mago | 1.62.0 | dev | yes | same pin as kaly-mago 0.3.0 |
| nyholm/psr7 (+ psr7-server) | 1.8.3 / 1.1.0 | dev (demo) | yes | PSR-7/17 for the demo and TestClient |
| Actual CSS | 0.22.0 | vendored asset | yes | `assets/vendor/actual-css/0.22.0/` from the npm tarball (byte-identical to kaly-demo-app's copy), MIT |
| data-grid-component | 3.11.0 | vendored asset | yes (P2 markup + contract; JS not browser-tested) | `assets/vendor/data-grid/3.11.0/` from npm; MIT. Local checkout is 3.10.0: `data-source.js` and `query-state.js` are identical in 3.11.0; 3.11 adds `th[data-first-filter-option]`. The demo confirms the plain GET query shape and `{rows,total}`; `src` still discards server rows and refetches. |

### Kaly 0.17.1 — facts that shape the package

> Historical P0 baseline. 0.18.0 adds `App::addAssetSource()` /
> `AssetSources::with()`; everything else below still applies.

- **No package discovery.** `App` only loads `modules/*/config.php` of the application. The app enables admin through its own `modules/Admin/config.php`, which calls `Kaly\Admin\Admin::mount(...)` (templates, `Shell`, guard, middleware chain). Module `templatesDir()`/`assetsDir()` are fixed to the app folder.
- **Routing**: Kaly's native convention routing maps `<Module>\Controller\CustomersController::index` to `/customers`, `show(string $id)` to `/customers/show/{id}`, and `editPost`/`archivePost` to POST on the bare action URL. Bare actions answer GET/HEAD only. Explicit routes (`get/post/put/patch/delete/map`, `prefix()->middleware()->group()`, `RouteDefinition::name()/where()/priority()`) remain an escape hatch; explicit routing owns the action and disables its conventional URL. `Admin::mount()` leaves the choice to the application. URL generation: `$ctx->url()` / `$ctx->urlFor()`, template `$url('name', $params)` / `$url->for([Controller::class, 'action'], $args)`. `UrlView::for()` is the staged upstream addition this package requires. Ordering: priority, static segments, placeholder count, declaration. 405 with `Allow` is authoritative; GET implies HEAD.
- **Module middleware**: `$module->middleware(A::class, B::class)` covers routes, claims and convention; no `except()`, so the login lives in another module.
- **Auth** (`Kaly\Auth`): `Authentication` (`isAuthenticated/principal/allows/authenticate`), `SessionAuthentication::login/logout/identifier`, `PermissionSet` (flat strings/enums, no roles). The handler gets it via `Kaly\Core\HttpContext::from($request)->auth()` (namespace is **Core**, not Http). No `RequireAuthenticated`: the app writes `ResolveUser` + guard (docs/auth.md).
- **CSRF**: `Kaly\Http\Csrf\Csrf` + `Kaly\Core\Middleware\CsrfMiddleware` (field `_csrf`, header `X-CSRF-Token`, 403 `InvalidCsrfTokenException`). Template `$csrf->token()/fieldName()`. Login/logout rotate the secret.
- **Redirects**: `RedirectException` defaults to **307**; pass `RedirectException::OTHER_REDIRECT` (303). `AbstractController::redirectToRoute()` defaults to 303.
- **Flash**: none in Kaly. Build on `SessionInterface::set()/pull()` if needed.
- **Errors**: `NotFoundException`, `ForbiddenException`, `BadRequestException`, `MethodNotAllowedException`… map to status with empty bodies; custom pages via `Kaly\Core\ErrorViewInterface`.
- **Handlers**: controllers built per request (`Injector::make`), constructor gets `ServerRequestInterface` + services; return `View::of()`, `JsonResult::of()`, array (JSON) or PSR-7 response. Action args: route params + optional `RequestInput` DTO.
- **Templates**: reserved shared variables `url`, `asset`, `auth`, `csrf`, `csp`, `i18n` (page data using them throws). Shared data reaches layouts and partials; page data does not reach layouts (pass it via `$v->layout(..., $data)`).
- **Assets**: `Assets` (dev `/_assets/<ns>/…` through `AssetServer`; prod `/assets/<version>/<ns>/…` requiring `APP_ASSETS_VERSION` or `AssetPublisher::publish()`). `AssetSources` is built only from app `assets/` and `modules/*/assets` and is final/immutable → a vendor package must be composed by `rebind(AssetSources::class, …)` with the **complete** list (friction, see SPIKE-REPORT).
- **Testing**: `Kaly\Test\TestClient::for($app)` (form/json/query/cookies, `maxRedirects`), `Kaly\Test\MemorySessionProvider` for multi-request flows.

### kaly-tpl 0.6.2

> Superseded by 0.7.0: ordered paths per namespace with `prependPath()` /
> `appendPath()`; the no-override limitation below no longer applies.


- No auto-escape: `$v->e()`, `attr()`, `url()` (unsafe schemes → `#`), `attrs()`, `json()`; trusted markup only through `Kaly\Tpl\Html`.
- One directory per namespace; `addPath()` **replaces**. No per-file override cascade → an app module named `Admin` must not have a `templates/` folder (it would replace `@admin`). Overriding a single package template is an open question.
- `push('name')`/`end()` + `stack('name')` carry per-page `<head>`/script markup into the layout; the layout renders `$v->stack('head')` and `$v->stack('scripts')`. Exercised by the standard list pages.
- `inc()` = isolated include (sees its data, globals, shared data). Blocks are global to a render.
- kaly-forms interop: `<?= $form ?>` works; `$v->e($form)` double-escapes; `$v->raw($form)` is a TypeError (`Kaly\Forms\Html` ≠ `Kaly\Tpl\Html`).

### kaly-forms 0.3.0 (P3, exercised)

> Superseded in part by 0.4.0: `Kaly\Forms\Theme\ActualTheme` and
> `ActualProfile` now ship in the package; `FormErrors` remains app code.


- `FormFactory::create(name, action, method, children, actions, …)`, `Fields` facade (text, email, textarea, choice, checkbox, radio, numeric, date…, readonly, hidden), `FormState::from(values, errors)`, `FormError`, optional `StructuralValidator`. `Form::withState()`, `<?= $form ?>` rendering.
- Renders via PHP string building; theming through `FormTheme` + `RenderProfile`. **No Actual CSS theme ships in the package**: the working one is app code in `kaly-demo-app/src/Forms/ActualTheme.php` (and `FormErrors.php` for validation → `FormError`). Copied into `examples/demo/src/Forms/`; do not depend on the reference app.
- **No allowed-field extraction** (mass assignment): use a `RequestInput` DTO per form (`InputMapper::mapResult()` builds it from constructor parameters only) and never persist `InputResult::values()` (raw input). `ReadonlyField` emits a client-controlled hidden mirror.
- `InputMapper` missing fields produce a 400 (`InputResult::status()`), not a 422; form controllers re-render any invalid result as 422 with `InputResult::validation()`.
- Flat field names only; unchecked checkbox submits nothing (use `bool $x = false` in DTOs). No CSRF ownership: add `hidden('_csrf')` + token in `FormState` and keep Kaly's `CsrfMiddleware` on the module.

### data-grid 3.12.0 (P2, highest risk)

- Remote mode: `src` attribute → `FetchDataSource`, plain GET. Query string: `page` (1-based), `pageSize` (default 10; sizes 10/25/50/100/250), `search`, `sort[i][field]`, `sort[i][direction]` (asc|desc), `filters[field][operator]`, `filters[field][value]` (array for `between`/`in`). Operators: `eq neq contains notContains startsWith notStartsWith endsWith notEndsWith lt lte gt gte between in empty notEmpty`. PHP's `$_GET` parses this natively.
- Response: `{ "rows": [...], "total": n, "hasMore"?: bool, "meta"?: { "unfilteredTotal", "filters", "actions", "aggregates" } }`; row key `id` by default (`row-key`); per-row actions in `row.$actions`. Non-2xx → `data-error` + `loadError` event. **`demo/demo-server.php` in the repo uses an outdated shape; use `demo/server.js` and `docs/server-data.md` as reference.**
- Declarative adoption: a child `<table>` with `th[data-field]` (+ `data-sortable`, `data-filter`, `data-format`…). Local lists also render `tr[data-row-key]`, `td[data-value]`, `td[data-actions]`; remote lists leave the body empty and load from `src` or `data-state`.
- Server-rendered start: one direct child `<script type="application/json" data-state>` declares `initialQuery` and `initialResult` (same `QueryState`/`PageResult` contracts). With a result, the first load renders it without requesting that page. Only the first load uses it, and only while the query is still the initial one; use `JSON_HEX_TAG`. No built-in URL/history sync (recipe: `demo/url-state.js`).
- Rendering is `textContent` by default; `{html}` is explicit opt-in; action URLs with `javascript:`/`data:` are neutralised. Confirmation uses `window.confirm` (not a security control).
- Dist: `dist/data-grid.min.js` (ESM, registers element) + `dist/data-grid.min.css`; Actual theme `themes/actual.css` (vendored as `theme-actual.css`); `DataGrid.setDefaultControlClasses({...})` for Actual buttons/inputs.

### Actual CSS 0.22.0

- Shell: `.sidebar-shell` (aside + main, side by side from 64rem; below, the aside is hidden and the drawer needs JS or Invoker Commands). kaly-admin adds a `<details>` narrow-screen nav in `assets/admin.css` so navigation stays reachable. The "Admini" demo (`actual-css/demo/sites/admini/`) uses demo-local `.admini-*` classes: do not depend on them.
- Nav: `ul.nav-list > li > a.nav-link[aria-current=page]`. Alerts: `.alert success|warning|danger`. Tables: `.table-wrap > table.table`. Pagination: `nav > ol.pagination > li > a.btn.ghost` (`aria-current="page"`, disabled `span[aria-disabled]`). Fields: `label.field > span.field-label + .input|.select + span.field-error`, `aria-invalid`. Buttons: `.btn [primary|danger|neutral] [outline|ghost|soft] [sm]`. Confirmation dialog: `dialog.modal` (kaly-admin uses an ordinary server-rendered confirmation page).
- `dist/actual.full.js` (IIFE, 69 KB) enables enhancers (flyout, drawer); not shipped yet (re-add from the npm tarball when an enhancer is needed). No icon font bundled (Tabler via CDN in demos): `NavItem::$icon` renders `ti ti-*` classes only if the app loads Tabler.

### kaly-demo-app (reference app, not a dependency)

Patterns reused: `bootstrap.php` composition shared by web and tests, module `config.php` with `$module->middleware(CsrfMiddleware::class)`, `View::of('@ns/tpl')`, CSRF token scraping in tests, `public/router.php`. It has **no** auth, flash, data-grid or admin. Its `ActualTheme`/`FormErrors` are the kaly-forms starting point for P3.

### myc-next-kaly

Has a `modules/Backoffice` (capabilities, `RequireBackoffice` middleware, operators page) on older versions (kaly ^0.6, Twig, PHPUnit). Read for product ideas only; never a dependency.
