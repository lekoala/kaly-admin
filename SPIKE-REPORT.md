# Spike report

Status: **P0 done; P1 done except flash messages (deferred to P3).** P2–P4 not started. Unchecked or "TBD" sections are not evidence.
Last update: 2026-12-03.

## Summary / recommendation

- Implemented: package skeleton on released dependencies; `Admin::mount()` that always installs identity → CSRF → `AdminGuard` (deny by default); tooling (Mago fmt/lint/analyze/guard, kaly-tests, CI file); `@admin` layout on Actual CSS `sidebar-shell` with no-JS narrow navigation; explicit `Shell`/`NavItem` menu; package assets served without Node (dev server and publisher, deployment documented in README); demo app with a public Login module and a guarded Admin module; two custom pages (dashboard, settings); configurable admin mount proven at `/staff` (R02); 10 HTTP tests.
- Deferred: everything from P2 on (resources, query, data-grid, forms, actions, external source, settings form); flash messages; custom error pages.
- Blocked: nothing so far. Frictions are listed below.
- Recommendation: **proceed** with P1 completion and P2. No blocker found in Kaly, kaly-tpl or the asset pipeline.

## Dependency evidence

| Component | Version / commit | Actual API or symbol | Verified by | Limitations |
| --- | --- | --- | --- | --- |
| Kaly | 0.17.1 (`2505a00`) | `App::default/configure/middleware/boot`, `Module::mount/withoutConventionRouting/middleware/routes`, `Routes::get/post`, `AbstractController::redirectToRoute`, `RedirectException`, `ForbiddenException`, `CsrfMiddleware`, `SessionAuthentication`, `HttpContext` (in `Kaly\Core`), `Assets`/`AssetSources`/`AssetServer`/`AssetPublisher`, `TestClient`, `MemorySessionProvider` | `tests/Shell.test.php`, curl against `composer serve` | no vendor discovery; no flash; `RedirectException` 307 default; `AssetSources` not extensible |
| kaly-di | 0.6.1 | `Definitions::set/bind/rebind/callback` | demo bootstrap + `Admin::mount()` | — |
| kaly-forms | 0.3.0 (not installed here) | `FormFactory`, `Fields`, `FormState`, `FormTheme` (read, not exercised) | source reading in kaly-demo-app/vendor | no Actual theme shipped, no allowed-field extraction, flat names |
| Templates (kaly-tpl) | 0.6.2 | `ViewEngine`, `KalyTplRenderer`, `$v->layout/inc/e/attr/url/title/content` | layout + demo templates rendered in tests | one directory per namespace, no per-file override |
| Actual CSS | 0.22.0 (npm tarball) | `.sidebar-shell`, `.nav-list/.nav-link[aria-current]`, `.topbar`, `.cluster`, `.stack`, `.card`, `.alert`, `.field`, `.btn` | rendered markup asserted in tests; visual check not done | mobile drawer needs JS; no icons bundled |
| data-grid | 3.11.0 (npm tarball, vendored) | remote protocol read from source (see docs/integrations.md) | **not exercised yet** | `src` discards server `<tbody>` and always fetches unless `initialResult` (JS-only) |
| kaly-tests | 0.6.0 | `test()`, `expect()`, `expectResponse()`, `ResourceDefinitions::factory()` | `composer test:suite` | — |

## Decisions and deviations

| Question | Decision | Evidence / tradeoff |
| --- | --- | --- |
| Enabling the package in an app | App-owned stub `modules/Admin/config.php` calls `Admin::mount($module, $di, shell:, guard:, identity:)` then declares routes | Kaly never loads vendor modules (kaly docs/modules.md). ~25 lines of glue per app; the guard cannot be forgotten. |
| Template namespace and overrides | Package templates under `@admin`; app module `Admin` must have no `templates/` folder. **No override mechanism**: pages are app templates, the shell is customized via `Shell` + Actual CSS tokens | kaly-tpl `addPath()` replaces a namespace; a fallback layer now would be speculative. Revisit on a real need (draft in docs/upstream-issues.md). |
| Template/asset delivery | Prebuilt files vendored in `assets/` and **kept in the package**, only what is used (Actual CSS 0.22.0 css, data-grid 3.11.0, `admin.css`; `actual.full.js` dropped until an enhancer is needed); app composes `AssetSources` explicitly (`app` + `admin`); dev via `AssetServer`, prod via `AssetPublisher` (`composer demo:publish`) | No-Node-for-adopters is a hard requirement. ~350 KB, versioned paths, MIT licences next to files, `-text` in .gitattributes keeps upstream bytes. |
| Shell data | Layout receives `shell` + `current` from the page: `$v->layout('@admin/layout', [...])` | kaly-tpl layouts don't see page data; explicit and one line per page. Revisit if it becomes repetitive. |
| Account label | Displayed only if the principal is `Stringable` | Avoids an admin "user" contract. Open: keep or replace. |
| Authentication / guard | Identity stays app-owned (`Demo\Auth\ResolveUser`, permission name). The package ships `AdminGuard(permission, ?loginRoute)` on Kaly's `Authentication`: anonymous → 303 login (or 403), missing permission → 403; `Admin::mount()` always installs it | Deny by default becomes structural instead of documented, and removes per-app guard boilerplate. Uses only Kaly auth primitives. |
| Mobile navigation without JS | `<details>` nav visible below 64rem (`assets/admin.css`) | Actual's drawer needs JS/Invoker Commands. |
| Tooling | Mago only (no PHPStan), kaly-tests (no PHPUnit), PHP ^8.3 | Matches kaly-demo-app (Mago + kaly-tests) and libraries (^8.3). |
| Resource registration / representation | TBD (P2) | |
| Query shape and transport mapping | TBD (P2). Candidate: parse data-grid's query string directly (`page`, `pageSize`, `sort[i]`, `filters[f]`) for both HTML and JSON | |
| JS enhancement and fallback | TBD (P2). Known: `src` drops server rows → opt-in enhancement or `initialResult` bridge | |
| Form integration and ownership | TBD (P3) | |
| Explicit create/delete scope | TBD (P4) | |

## Reproduction

- Installation: `composer install` (PHP ≥ 8.3, no Node).
- Demo: `composer serve` → http://127.0.0.1:8080/admin (redirects to `/login`; pick a fixture user). `examples/demo/.env` sets `APP_DEBUG=true` (dev asset URLs). Production-like: `APP_DEBUG=false` in `examples/demo/.env.local` then `composer demo:publish`.
- Tests: `composer test` (format, lint, analyze, guard, kaly-tests). Suite only: `composer test:suite`.
- Verified locally on 2026-12-03: `composer test` green on PHP 8.5.13; `kaly-tests` green on PHP 8.3.21 and 8.4.7. `--prefer-lowest` and the GitHub workflow **not run** (repo not pushed).
- Browser checks: **not done**. curl on the built-in server: anonymous 303 → login, login 303 → `/admin`, dashboard 200, CSS 200 `text/css`, `/_assets/admin/../../composer.json` 404.
- Acceptance results: R01 (nav duplicates only), R02 (non-default `/staff` mount; old prefix 404), R03 (custom pages), F04 (login/logout), F05 (account label), R07 (GET on POST route → 405). Everything else not covered yet.

## Complexity audit

- Production PHP LOC (src/): ~180 (4 classes: `Admin`, `AdminGuard`, `Shell`, `NavItem`).
- Templates and integration CSS: 86 (2 templates) + 21 (`admin.css`); no JS.
- Direct runtime dependencies: kaly, kaly-di, kaly-contracts, kaly-tpl.
- Demo-only / test-only dependencies: kaly-tests, mago, nyholm/psr7, nyholm/psr7-server. Demo app: 482 lines; tests: 188 lines.
- Vendored assets: Actual CSS 0.22.0 (css + js), data-grid 3.11.0 (min js/css + Actual theme).
- New public contracts and why: `Admin::mount()` (Kaly has no vendor module discovery; makes the guard structural), `AdminGuard` (deny by default on Kaly auth), `Shell`/`NavItem` (explicit menu with duplicate check).
- Abstractions removed or avoided: `Navigation` class merged into `Shell`; per-app `RequireAdmin` replaced by package `AdminGuard`; no auth/user contract; no admin user interface; no template override layer; no asset abstraction (Kaly's own).
- Upstream issues (drafts with reproducers in [docs/upstream-issues.md](docs/upstream-issues.md); not filed):
  1. Kaly: a library cannot add an asset namespace without redefining the whole `AssetSources` list (`App.php:651-659`, `AssetSources` final). Reproducer: `$di->rebind(AssetSources::class, new AssetSources(['app' => …, 'admin' => …]))` in `configure()` silently drops module asset namespaces.
  2. kaly-tpl: no per-file template fallback; a package namespace can only be replaced whole (`TemplateLocator::addPath`).
  3. data-grid: `demo/demo-server.php` still answers `{meta:{total}, data}` while `parseResult` expects `{rows, total}`.
  4. Kaly docs: `docs/views.md` mentions `kaly-tpl:^0.4` and `@Module/template` (code uses the decamelized id).

## Remaining questions before 0.1

- Security gaps: no record-level authorization yet.
- Integration gaps: flash messages; data-grid initial render; kaly-forms Actual theme location.
- Breaking or unstable APIs: everything in `src/` is spike-level.
- Documentation gaps: adopter setup is only shown through the demo.
- Proposed next smallest change: see HANDOFF.md.
