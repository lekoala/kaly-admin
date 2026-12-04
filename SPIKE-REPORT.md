# Spike report

Status: **P0–P5, P6a, P6b and P7 done; P8 release validation in progress. Candidate 0.1, not tagged or published.** Unchecked or "TBD" sections are not evidence.
Last update: 2026-12-04.

## Summary / recommendation

- Implemented: package skeleton on released dependencies; `Admin::mount()` that always installs identity → CSRF → `AdminGuard` (deny by default); tooling (Mago fmt/lint/analyze/guard, kaly-tests, CI file); `@admin` layout on Actual CSS `sidebar-shell` with no-JS narrow navigation; explicit `Shell`/`NavItem` menu; package assets served without Node (dev server and publisher, deployment documented in README); demo app with a public Login module and a guarded Admin module; custom pages (dashboard, settings); configurable admin mount proven at `/staff` (R02); **read-only customers list over SQLite** with one `ListQuery` serving HTML and JSON (`{rows,total}`), allowlisted sorts/filters, capped page size, escaped cells and stable IDs; opt-in data-grid enhancement; **invoices** external-style fake with a safe 502 failure path; **customer detail/edit/archive** with kaly-forms, Kaly CSRF/InputMapper, allow-listed DTO, 422 re-render and 303 redirect; **failed-task retry** as one explicit domain operation; **settings form** on the same shell; package `Flash` on `SessionInterface`; P4 audit and adopter guide; **P5 Products**: list/search/filter/sort, shared create/edit form, detail, deactivate confirmation, nav, separate create/update/deactivate permissions, app-owned create with DB-enforced per-tenant SKU uniqueness; **data-grid 3.12.0 state block** so the enhanced list starts from the server query and rows; **P6a/P6b test catalog** with identifier-only tests and native kaly-tests completeness reporting; **P7 standard lists** with one shared responder/template for Customers, Products, Invoices and failed Tasks, optional initial state, no-JS fallback, server-driven row actions and removed grid routes; 46 tests / 341 assertions (the 7 app comparator tool tests were removed after native parity).
- Deferred: custom error pages; dev-only browser harness for U02/U03; cold-install and external-consumer validation (P8); delete (decided against for 0.1); `--prefer-lowest` and the GitHub workflow (repo not pushed).
- Blocked: nothing. Frictions are listed below.
- Recommendation: finish P8 evidence (cold install, browser harness, lowest dependencies, API inventory) before freezing 0.1. Do not tag or publish from the spike.

## Dependency evidence

| Component | Version / commit | Actual API or symbol | Verified by | Limitations |
| --- | --- | --- | --- | --- |
| Kaly | 0.18.0 | `App::default/configure/addAssetSource/middleware/boot`, `Module::mount/withoutConventionRouting/middleware/routes`, `Routes::get/post`, `AbstractController::redirectToRoute`, `RedirectException`, `ForbiddenException`, `NotFoundException`, `HttpException` (409 subclass), `CsrfMiddleware`/`Csrf`, `SessionAuthentication`, `SessionInterface`, `InputMapperInterface`/`RequestInput`/`ValidatableInput`, `Validator`, `HttpContext` (in `Kaly\Core`), `Assets`/`AssetSources`/`AssetServer`/`AssetPublisher`, `TestClient`, `MemorySessionProvider` | all suites + curl against `composer serve` | no vendor discovery; no flash (package `Flash` on `SessionInterface`); `RedirectException` 307 default; `InputMapper` missing fields are a 400, so form controllers re-render them as 422 |
| kaly-di | 0.6.1 | `Definitions::set/bind/rebind/callback` | demo bootstrap + `Admin::mount()` | — |
| kaly-forms | 0.4.0 | `FormFactory`, `Fields`, `Form`, `FormState`, `SubmitAction`, `ActualProfile`, `ActualTheme`, `FormError`, structural validation | customer edit, settings form, 422 re-render (F01–F03, P03.settings) | no allowed-field extraction (use `RequestInput`), flat field names, no CSRF ownership; `FormErrors` stays app code |
| Templates (kaly-tpl) | 0.7.0 | `ViewEngine`, `KalyTplRenderer`, `setPath`/`prependPath`/`appendPath`, `$v->layout/inc/e/attr/url/title/content/stack/push/end` | layout + demo templates rendered in tests; per-page `head`/`scripts` stacks for the grid | ordered paths exist; the package still owns `@admin` and does not use overrides yet |
| Actual CSS | 0.22.0 (npm tarball) | `.sidebar-shell`, `.nav-list/.nav-link[aria-current]`, `.topbar`, `.cluster`, `.stack`, `.card`, `.alert`, `.table-wrap/.table`, `.pagination`, `.field`, `.btn`, `.badge` | rendered markup asserted in tests; visual check not done | mobile drawer needs JS; no icons bundled |
| data-grid | 3.12.0 (GitHub tag, vendored) | remote GET query shape (`page`, `pageSize`, `search`, `sort[i]`, `filters[f]`), `{rows,total,hasMore,meta}`, declarative `<table>`, `src`, `data-state` (`initialQuery`/`initialResult`) | Q04/U01, state-block parity and JSON contract asserted; **browser JS not exercised** | browser history/back and keyboard still unverified (U02/U03) |
| kaly-tests | 0.8.0 | `test()`, `expect()`, `expectResponse()`, `ResourceDefinitions::factory()`, `--catalog`/`--catalog-check`/`--require-complete` | `composer test:suite`, `composer catalog` | — |

## Decisions and deviations

| Question | Decision | Evidence / tradeoff |
| --- | --- | --- |
| Enabling the package in an app | App-owned stub `modules/Admin/config.php` calls `Admin::mount($module, $di, shell:, guard:, identity:)` then declares routes | Kaly never loads vendor modules (kaly docs/modules.md). ~25 lines of glue per app; the guard cannot be forgotten. |
| Template namespace and overrides | Package templates under `@admin`; app module `Admin` must have no `templates/` folder. Pages are app templates, the shell is customized via `Shell` + Actual CSS tokens. A single package template can be overridden with `ViewEngine::prependPath('admin', …)` (kaly-tpl 0.7) | `addPath()` still replaces a namespace, so module auto-discovery would drop the package templates; explicit `prependPath()` is the safe override. Not used by the demo yet. |
| Template/asset delivery | Prebuilt files vendored in `assets/` and **kept in the package**, only what is used (Actual CSS 0.22.0 css, data-grid 3.12.0, `admin.css`; `actual.full.js` dropped until an enhancer is needed); the app contributes it with `App::addAssetSource('admin', …)`; dev via `AssetServer`, prod via `AssetPublisher` (`composer demo:publish`) | No-Node-for-adopters is a hard requirement. ~350 KB, versioned paths, MIT licences next to files, `-text` in .gitattributes keeps upstream bytes. Additive contribution keeps app and module namespaces. |
| Shell data | Layout receives `shell` + `current` from the page: `$v->layout('@admin/layout', [...])` | kaly-tpl layouts don't see page data; explicit and one line per page. Revisit if it becomes repetitive. |
| Account label | Displayed only if the principal is `Stringable` | Avoids an admin "user" contract. Open: keep or replace. |
| Authentication / guard | Identity stays app-owned (`Demo\Auth\ResolveUser`, permission name). The package ships `AdminGuard(permission, ?loginRoute)` on Kaly's `Authentication`: anonymous → 303 login (or 403), missing permission → 403; `Admin::mount()` always installs it | Deny by default becomes structural instead of documented, and removes per-app guard boilerplate. Uses only Kaly auth primitives. |
| Mobile navigation without JS | `<details>` nav visible below 64rem (`assets/admin.css`) | Actual's drawer needs JS/Invoker Commands. |
| Tooling | Mago only (no PHPStan), kaly-tests (no PHPUnit), PHP ^8.3 | Matches kaly-demo-app (Mago + kaly-tests) and libraries (^8.3). |
| Resource registration / representation | **No resource class.** The app declares routes + nav, a `ListSpec`, a `ListDefinition` (columns/filters/actions) and maps `ListSort`/`ListFilter` to its own SQL. `ListQuery`/`ListPage` remain the data contracts; `ListResponder` is presentation only | Reflection-driven resources were rejected. One package `@admin/list` template serves four lists; custom cell templates stay app-owned. Tenant scoping stays in the repository; the package never sees a tenant. |
| Query shape and transport mapping | Parse data-grid's query string directly for HTML and JSON (`page`, `pageSize`, `search`, `sort[i][field|direction]`, `filters[f][operator|value]`). Unknown keys/fields/operators/directions → 400; `pageSize` capped by the spec (100 customers); out-of-range page = empty page, not an error | Q04 asserts identical IDs/order/total; Q02/Q03/Q05 cover rejection, injection-like values and empty pages. `meta` adds `unfilteredTotal`, `page`, `pageSize`, filter options. |
| JS enhancement and fallback | **Standard list**: one page loads data-grid, server-renders the table and record links, and embeds optional `initialQuery`/`initialResult` from the same `ListQuery`/`ListPage` as `/data`. With JS, data-grid owns search/sort/filter/pagination; without JS, a `noscript` form and links remain. Failed Tasks use a local grid without `/data`. | data-grid 3.12.0 declarative table + `data-state`; JSON_HEX_TAG; U01 asserts the decoded block equals the JSON endpoint and rendered row IDs. Chromium run confirmed sort/filter requests, actions and the local tasks grid. |
| Form integration and ownership | kaly-forms owns presentation; the app owns the schema and validation. `FormFactory` gets the shipped `ActualProfile`; each form has a `RequestInput` DTO (the allow-list) and `ValidatableInput` rules; `InputMapperInterface::mapResult()` → 422 with `FormError`s or 303 after the domain call. CSRF stays Kaly's hidden `_csrf` + module middleware. | F01–F04, P03.settings. `InputResult::values()` is raw input: the app never persists it. Mass assignment is impossible because only DTO constructor properties are read (F03). `FormErrors` (validation → `FormError`) remains app code. |
| Record-level authorization | Guard checks `ADMIN_ACCESS`; each edit/archive/retry handler checks its own permission (`CUSTOMERS_UPDATE`, `TASKS_RETRY`, `SETTINGS_UPDATE`), then looks the record up **with the tenant in the WHERE clause**. A missing record is a 404, so a cross-tenant id does not disclose existence. | R04 (reader 403), R05 (cross-tenant 404 on read/edit/archive/update/retry), A03 (409 on impossible transition). Buttons are hidden too, but every direct request is checked. |
| Flash messages | Package `Flash` on Kaly's `SessionInterface`: `add(type, message)` before a redirect, `take()` on the next render. The layout renders `messages` passed by the page; output is escaped there. | F01, P03.settings and A02.archive show a message once and not on reload. No new Kaly primitive and no query-string status. |
| Explicit create/delete scope | **Create is app-owned and now demonstrated (P5 Products); no generic create primitive and no delete in 0.1.** Archive/deactivate preserve records. | P5 added `GET /products/new` + `POST /products`, a shared create/edit form, tenant-scoped uniqueness and a 422 duplicate SKU. The orchestration is application code; no second resource shared enough create logic to abstract it. Delete would need retention semantics; revisit with a real requirement. |

## Reproduction

- Installation: `composer install` (PHP ≥ 8.3 + `pdo_sqlite`, no Node).
- Demo: `composer serve` → http://127.0.0.1:8080/admin (redirects to `/login`; pick a fixture user). `examples/demo/.env` sets `APP_DEBUG=true` (dev asset URLs). Customers live in `examples/demo/temp/demo.sqlite` (seeded on first boot; delete to reseed). Production-like: `APP_DEBUG=false` in `examples/demo/.env.local` then `composer demo:publish`.
- Tests: `composer test` (format, lint, analyze, guard, kaly-tests). Suite only: `composer test:suite`. 46 tests / 335 assertions (5 HTTP suites; every definition is catalogued).
- Verified locally on 2026-12-03 and again on 2026-12-04 after updating Kaly 0.18.0 / kaly-tpl 0.7.0 / kaly-forms 0.4.0 / kaly-tests 0.8.0 / data-grid 3.12.0 / mago 1.63.2: `composer test` green (46 tests / 335 assertions) on PHP 8.5.13; `kaly-tests` green on PHP 8.3.21/8.4.7/8.5.13. `--prefer-lowest` and the GitHub workflow **not run** (repo not pushed).
- Browser checks: **no real browser**. curl on the built-in server: anonymous 303 → login, login 303 → `/admin`, dashboard/customer list/detail/edit/invoices/tasks/settings/product list/create/edit/detail/deactivate/grid 200, CSS 200 `text/css`, `/_assets/admin/../../composer.json` 404.
- Acceptance results: R01 (nav duplicates), R02 (`/staff` mount; old prefix 404), R03 (custom pages + list/data), R04 (reader can view, direct edit/archive/retry/settings/product mutations denied), R05 (cross-tenant 404 across detail/edit/update/archive/retry/product update/deactivate), R06 (rows and totals scoped), R07 (GET on POST → 405), Q01/Q02 (valid query defaults, malformed input), Q03 (injection-like search/filter), Q04 (HTML/JSON parity for customers and products), Q05 (empty/out-of-range), Q06 (failed upstream → generic 502), F01–F05 (valid/invalid update, mass assignment, CSRF, escaping; product create/edit/duplicate), A01–A04 (no GET side effect, archive/deactivate/retry, impossible transition, no open redirect), U01.plain (plain list without JS), U01.grid (grid state block equals the JSON endpoint), U04 (no Node; publisher run), P03.settings (settings). Not covered: U02 real browser data-grid JS, U03 narrow viewport/keyboard; delete by decision.

## Complexity audit

- Production PHP LOC (src/): 761 lines across 10 classes: `Admin`, `AdminGuard`, `Flash`, `Shell`, `NavItem`, `List\{ListQuery,ListSpec,ListPage,ListSort,ListFilter}`. P5 added **zero package classes**; `Flash` is ~55 lines; the list layer is 5 small value/parser classes.
- Templates and integration CSS: 92 package template lines (`layout`, `_nav`) + 21 (`admin.css`); demo templates (12) and controllers are app code. No JS of our own.
- Direct runtime dependencies: kaly, kaly-di, kaly-contracts, kaly-tpl, kaly-forms (0.4.0).
- Demo-only / test-only dependencies: kaly-tests, mago, nyholm/psr7, nyholm/psr7-server. Demo app: 4034 lines including templates/controllers/fixtures/theme copy; tests: 1435 lines (5 suites + helpers). P5 added no package class; the extra app code is the Products resource and its tests.
- Vendored assets: Actual CSS 0.22.0 (css + js), data-grid 3.12.0 (min js/css + Actual theme).
- New public contracts and why: `Admin::mount()` (Kaly has no vendor module discovery; makes the guard structural), `AdminGuard` (deny by default on Kaly auth), `Shell`/`NavItem` (explicit menu with duplicate check), `ListQuery`/`ListSpec`/`ListPage` (one validated, allowlisted query shared by HTML and JSON), `Flash` (Kaly has no flash and P3 needs post-redirect feedback).
- Abstractions removed or avoided: `Navigation` class merged into `Shell`; per-app `RequireAdmin` replaced by package `AdminGuard`; no auth/user contract; no admin user interface; no template override layer of our own (kaly-tpl 0.7 `prependPath()` provides one); no asset abstraction (Kaly's own `addAssetSource()`); **no Resource class, no query builder, no ORM, no generic column metadata, no generic form schema**; the repository owns SQL/tenant scope, the DTO owns the input allow-list and kaly-forms owns presentation.
- Upstream issues (drafts with reproducers in [docs/upstream-issues.md](docs/upstream-issues.md); not filed):
  1. ~~Kaly: a library cannot add an asset namespace without redefining the whole `AssetSources` list.~~ **Resolved in 0.18.0** (`App::addAssetSource()`); the demo now uses it.
  2. ~~kaly-tpl: no per-file template fallback.~~ **Resolved in 0.7.0** (`prependPath()` / `appendPath()`).
  3. ~~data-grid: no declarative initial result/query.~~ **Resolved in 3.12.0** (`data-state` block); adopted here.
  4. ~~data-grid: stale `demo/demo-server.php`.~~ **Removed in 3.12.0**.
  5. Kaly docs: `docs/views.md` mentions `kaly-tpl:^0.4` and `@Module/template` (code uses the decamelized id).

## P4 audit

- **Four demo cases verified.** Customers (list/detail/edit/archive), invoices (read-only fake + failure), failed tasks (retry) and settings (form) are covered by HTTP tests. A curl run against `composer serve` (PHP 8.5.13) returned 200 for `/admin`, the customer list/detail/edit, invoices, tasks, settings and the grid page; CSS 200 `text/css`; the `/_assets/admin/../../composer.json` traversal returned 404. No real browser was available for U02/U03.
- **Compatibility:** the full suite was green on PHP 8.3.21, 8.4.7 and 8.5.13 (53 tests / 384 assertions on each at that time, after P5). `--prefer-lowest` and the GitHub workflow were not run because the repo has no remote.
- **Audit fixes:** moved `InvoiceSourceException` to its own file (PSR-4 correctness); fixed `archived_at` when the status field archives a customer (SQLite compared a bound string to an integer, so the `CASE` never fired) and added a regression assertion; added parser tests for defaults, cap, multi-sort, `in`/`empty` and malformed input; added a `%` filter case to Q03; added missing settings CSRF coverage.
- **No speculative abstraction added.** The rejected Resource/Repository/DataSource/Action hierarchy is documented in `docs/contracts.md` and `docs/architecture.md`; routes, SQL, forms and actions remain app code. The package adds only `Flash` beyond the list query and shell.
- **Security review:** every POST goes through Kaly `CsrfMiddleware` (F04 includes customer, archive, retry and settings); `AdminGuard` is always installed; each handler re-checks permission and tenant-scopes the lookup (R04/R05); no mass assignment (F03); output is escaped (F05); redirects are named routes only (A04); no arbitrary class/method or SQL identifier comes from a URL (Q02/Q03).
- **Create/delete:** P4 deferred both. P5 then reintroduced create on Products to test the assumption; see below. Delete remains absent.

## P5 — productivity exercise

- **Second resource:** Products (`/admin/products`) with list/search/filter/sort,
  HTML and JSON, opt-in grid, one shared create/edit form, detail, deactivate
  confirmation + POST, nav and **separate** `products.create`, `products.update`,
  `products.deactivate`. Create is app-owned and enforces per-tenant SKU
  uniqueness. No package abstraction was added.
- **Absolute budget** (`wc -l`, tests excluded, detailed in
  [docs/p5-productivity.md](docs/p5-productivity.md)):

  | Concern | Customers | Products |
  | --- | ---: | ---: |
  | Domain/input (entity + DTO + repository) | 341 | 392 |
  | Form definition | 56 | 50 |
  | **List (controller + page/table)** | **236** | **242** |
  | Record (controller + detail/action templates) | 303 | 387 |
  | Grid enhancement | 53 | 48 |
  | Routes/nav | 23 | 25 |
  | **Total** | **1012** | **1144** |

  Products costs 132 lines more; that is create, duplicate-SKU handling, separate
  permissions and a SKU filter, not copy. The list layer is 21–23 % of a
  resource and the list controllers are 98 % similar.
- **Similarity** (secondary): list controller 98 %, record controller 62 %,
  repository 73 %, input 76 %, form 67 %, presentation 86 %, controller
  orchestration 65 %, all compared code 75 %. The 80 % threshold is **not** the
  decision rule; absolute cost and ownership are.
- **Decision:** no `Resource` class and no new package primitive in P5.
  `src/` is unchanged. A `ListResponder` + standard `list/table/pagination/
  confirmation` templates is the strongest candidate (could remove most of the
  ~236–242 list lines while keeping tenant, permission, load callable and
  template explicit), but it is **deferred until the upstream kaly-tpl fallback
  and data-grid SSR work land**. No third resource; Invoices and failed tasks are
  the next real list cases.
- **Products contract checks:** DB `UNIQUE (tenant, sku)` plus a real
  unique-violation catch (duplicate create/edit tests exercise it); separate
  create/update/deactivate permissions (`nina` creates but cannot edit or
  deactivate); integer `price_cents`; tenant from the principal, never the DTO
  (submitted `tenant=b` ignored); atomic conditional deactivation (second POST
  409); CSRF on create/update/deactivate.
- **Create:** the P4 assumption ("no create") was wrong for a general toolkit;
  P5 demonstrates an app-owned create flow. No generic create contract; delete
  still needs retention semantics and remains absent.

## P6a — test catalog spike

- **Scope:** Kaly Admin only. No kaly-tests changes, no runner API, no execution
  status, no evidence integration.
- **Registry:** `docs/test-catalog.md` replaces `docs/acceptance.md`. Explicit
  `### ID — Title` scenarios are the executable contracts; `##` headings are
  documentation groups; other `###` headings are ignored.
- **Identifiers:** one test definition per scenario, identifier-only test names
  (`Q04`, `U01.plain`, `P05.list`) matching
  `^[A-Z][0-9]{2}(?:\.[a-z][a-z0-9]*(?:-[a-z0-9]+)*)?$`. Prefixes are declared in
  the catalog (`P`, `Q`, `R`, `F`, `A`, `U`); the semantic conflict was resolved as
  `R06` (tenant isolation) and `Q06` (external-source failure); combined
  `R03/R04` became `R03.list-data` after reviewing what the test actually
  asserts.
- **Comparator (6a):** `composer catalog` ran `kaly-tests --plan`, rejected
  filtered, restricted, empty, incomplete or invalid plans, counted definitions
  rather than dataset cases, resolved titles from the catalog and reported the
  catalog SHA-256. Prefixes are declared in the catalog; `Z01` is an unknown
  prefix and `Q99` an unknown scenario. `--require-complete` is opt-in and
  currently fails on U02/U03/U04. The application comparator was removed in 6b
  after native parity was replayed.
- **Before** (`docs/acceptance.md` versus the suite): 28 documented, 24 with at
  least one test, 4 missing (`R06`, `U02`, `U03`, `U04`), 10 IDs shared by
  multiple tests, 2 untagged tests and one combined `R03/R04` reference; `P01`
  and `P02` were not documented at all.
- **After (6a):** 49 documented scenarios, 46 implemented, 3 missing (`U02`,
  `U03`, `U04`), 0 unknown prefixes, 0 unknown scenarios, 0 invalid references,
  0 duplicate implementations and 7 deliberately uncatalogued tool tests. Those
  tool tests covered the Markdown parser, prefix validation, plan validation and
  diff semantics; they were removed in 6b.
- **Effort:** one catalog (49 scenarios), 46 initial identifier renames plus 8
  intent-based reclassifications, four small support classes, one CLI script and
  seven tool tests. No production `src/` change.
- **Friction:** identifier-only test output is noticeably less readable in the
  native runner; the catalog report restores titles. Renaming tests changed
  `file::name` identities, so failure history and reusable evidence keys from
  before P6a no longer match. Markdown parsing must stay strict enough to reject
  `Q4`, `Q04: old title` and `R03/R04` rather than silently treating them as
  uncatalogued.
- **Evaluation:** the external report is cheap, useful and already exposes the
  three intentional gaps without inventing a gate. Phase 6b should be decided
  from daily use: the strongest candidates are catalog titles in runner output
  and explicit contract metadata; execution status and evidence fingerprints
  remain deferred.

## P6b — native catalog adoption

- **Dependency:** kaly-tests **0.8.0** (tag `361050b`) ships optional Markdown
  catalogs. The application requires `^0.8`; no dev-main override or local
  patch is used.
- **Replay:** `composer catalog` (native `--catalog-check`) reports **49
  documented, 46 implemented, 3 missing** (`U02`, `U03`, `U04`), 0 unknown
  prefixes/scenarios, 0 invalid references, 0 duplicates and 0 uncatalogued
  definitions. `composer catalog:strict` exits 1 for exactly those three.
- **Parity before removal:** the native report matched the 6a comparator on
  counts, missing IDs and the 7 uncatalogued tool tests at the same catalog
  content. The 6a comparator was then deleted; later documentation-only catalog
  edits change the SHA-256 without changing the scenario definitions.
- **Reporting:** canonical titles appear in text, plan JSON and run JSON;
  `--id` and `file::name` identities are unchanged; JUnit contains no catalog
  metadata; the `catalog` field is absent when no catalog is active.
- **History and selection:** renaming a canonical title does not change failure
  history, `--id` or `--changed` selection; titles are never written to history.
  Partial runs reject duplicates they actually observe; global completeness
  requires the unrestricted `--catalog-check`.
- **Cost:** plan median 73.6 ms with the catalog versus 75.3 ms without on this
  49-scenario project; no measurable loading overhead.
- **Removed:** `tools/test-catalog.php` (204 lines), four `tests/Support/Catalog*`
  classes plus `TestCatalog.php` (449 lines) and `tests/TestCatalog.test.php`
  (191 lines), **844 lines total**, with no production `src/` change. The suite
  is now 46 tests / 335 assertions, all catalogued.
- **Upstream validation:** kaly-tests 0.8.0's own contract suite is green,
  including 146 catalog checks. The 0.8.0 release also diagnoses lowercase
  scenario IDs and rejects inert execution/evidence options in
  `--catalog-check`, closing the remaining 6a review notes.
- **Decision:** native support is canonical. No Markdown parser, plan diff or
  completeness gate remains in Kaly Admin; only the catalog document and the
  `composer catalog` wrappers do.

## P7 — Productivity consolidation

- **Scope:** prototype first in the demo, then promote only the stable parts.
  No Resource abstraction, reflection, ORM coupling or extension points.
- **Standard list:** `ListResponder`, `ListColumn`, `ListAction` and
  `ListDefinition` now own the HTML/JSON split, data-grid wiring, optional
  initial state, row-action decoration and filter metadata. The package template
  `@admin/list` replaces eight resource-specific templates.
- **Routes and fallbacks:** `/customers/grid` and `/products/grid` are removed.
  The standard list loads data-grid, server-renders the table and record links,
  and keeps search/filter/sort/pagination in a `noscript` form. Customers,
  Products and Invoices remain server-paginated; failed Tasks are a local
  data-grid with no JSON endpoint.
- **Actions:** row actions are declared in PHP with real URLs and explicit
  permission/status predicates. The same declaration feeds the fallback links,
  data-grid `row.$actions` and the JSON response. No generic action executor.
- **Measurements:** app-owned list code drops from 966 to 512 lines; shared
  package code adds 490 lines (241 classes, 249 templates). Total repository
  list code is 1002 lines, up 36 (3.7 %). Per-resource app list code drops from
  306/305/199/156 to 116/149/106/141 for Customers/Products/Invoices/Tasks.
  Full method and decision: [docs/p7-productivity.md](docs/p7-productivity.md).
- **Validation:** `composer test` green (46 tests / 341 assertions); catalog
  49/46/3 with 0 unknown/duplicate/uncatalogued. A real Chromium run confirmed
  grid initialization without a first data request, one request per sort/filter,
  correct row actions (inactive products omit Deactivate), and the local Tasks
  grid with Retry. No console errors.
- **Decision:** promote the responder and standard templates because four
  distinct lists validated them and they centralize the progressive-enhancement
  contract. Keep `ListSpec`/`ListQuery`/`ListPage`; the experiment found no
  unnecessary complexity there. The 35-line increase is accepted as the cost of
  a package-level list boundary; the alternative (demo-only) is recorded in the
  P7 document.
- **Deferred:** real-browser U02/U03 automation, narrow-viewport/keyboard
  checks and cold-install/external-consumer validation belong to P8.

## Remaining questions before 0.1

- Security gaps: no browser-level CSRF/JS automation; the data-grid JS path is asserted at the markup/state-block/contract level. Delete is intentionally absent; create is app-owned and demonstrated on Products.
- Integration gaps: P8 still needs automated cold install, production asset publication, external-consumer install, a dev-only browser harness (U02/U03), template-override verification, `--prefer-lowest` and `composer validate --strict`; no custom error pages.
- Breaking or unstable APIs: everything in `src/` is spike-level. Candidate 0.1 contracts are `Admin`, `AdminGuard`, `Shell`/`NavItem`, `ListSpec`/`ListQuery`/`ListPage`/`ListSort`/`ListFilter`, `ListColumn`/`ListAction`/`ListDefinition`/`ListResponder`, `Flash`.
- Test catalog gaps: U02 (JavaScript enhancement), U03 (narrow viewport/keyboard) and U04 (cold install) are documented but unimplemented. Phase 6b is adopted on kaly-tests 0.8.0; the app comparator is gone.
- Proposed next smallest change: complete P8 evidence (cold install, browser harness, lowest dependencies, public API inventory, getting-started recipe), then freeze/tag 0.1 only with approval.
