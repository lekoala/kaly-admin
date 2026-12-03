# Spike report

Status: **P0 done; P1 partly done (shell + one custom page).** P2–P4 not started. Unchecked or "TBD" sections are not evidence.
Last update: 2026-12-03.

## Summary / recommendation

- Implemented: package skeleton on released dependencies; tooling (Mago fmt/lint/analyze/guard, kaly-tests, CI file); `@admin` layout on Actual CSS `sidebar-shell` with no-JS narrow navigation; explicit `Shell`/`NavItem` menu; package assets served without Node (dev server and publisher); demo app with a public Login module and a guarded Admin module; 8 HTTP tests.
- Deferred: everything from P2 on (resources, query, data-grid, forms, actions, external source, settings); flash messages; custom error pages; second custom page; non-default prefix test (R02).
- Blocked: nothing so far. Frictions are listed below.
- Recommendation: **proceed** with P1 completion and P2. No blocker found in Kaly, kaly-tpl or the asset pipeline.

## Dependency evidence

| Component | Version / commit | Actual API or symbol | Verified by | Limitations |
| --- | --- | --- | --- | --- |
| Kaly | 0.17.1 (`2505a00`) | `App::default/configure/middleware/boot`, `Module::mount/withoutConventionRouting/middleware/routes`, `Routes::get/post`, `AbstractController::redirectToRoute`, `RedirectException`, `ForbiddenException`, `CsrfMiddleware`, `SessionAuthentication`, `HttpContext` (in `Kaly\Core`), `Assets`/`AssetSources`/`AssetServer`/`AssetPublisher`, `TestClient`, `MemorySessionProvider` | `tests/Shell.test.php`, curl against `composer serve` | no vendor discovery; no flash; `RedirectException` 307 default; `AssetSources` not extensible |
| kaly-di | 0.6.1 | `Definitions::set/bind/rebind/callback` | demo bootstrap + `Admin::registerTemplates()` | — |
| kaly-forms | 0.3.0 (not installed here) | `FormFactory`, `Fields`, `FormState`, `FormTheme` (read, not exercised) | source reading in kaly-demo-app/vendor | no Actual theme shipped, no allowed-field extraction, flat names |
| Templates (kaly-tpl) | 0.6.2 | `ViewEngine`, `KalyTplRenderer`, `$v->layout/inc/e/attr/url/title/content` | layout + demo templates rendered in tests | one directory per namespace, no per-file override |
| Actual CSS | 0.22.0 (npm tarball) | `.sidebar-shell`, `.nav-list/.nav-link[aria-current]`, `.topbar`, `.cluster`, `.stack`, `.card`, `.alert`, `.field`, `.btn` | rendered markup asserted in tests; visual check not done | mobile drawer needs JS; no icons bundled |
| data-grid | 3.11.0 (npm tarball, vendored) | remote protocol read from source (see docs/integrations.md) | **not exercised yet** | `src` discards server `<tbody>` and always fetches unless `initialResult` (JS-only) |
| kaly-tests | 0.6.0 | `test()`, `expect()`, `expectResponse()`, `ResourceDefinitions::factory()` | `composer test:suite` | — |

## Decisions and deviations

| Question | Decision | Evidence / tradeoff |
| --- | --- | --- |
| Enabling the package in an app | App-owned stub `modules/Admin/config.php` calls `Admin::registerTemplates($di)`, declares `Shell`, mounts routes and middleware | Kaly never loads vendor modules (kaly docs/modules.md). One file of glue per app. |
| Template namespace | Package templates under `@admin`; app module `Admin` must have no `templates/` folder | kaly-tpl `addPath()` replaces a namespace. Override of single templates is **open**. |
| Template/asset delivery | Prebuilt files vendored in `assets/` (Actual CSS 0.22.0, data-grid 3.11.0, `admin.css`); app composes `AssetSources` explicitly (`app` + `admin`); dev via `AssetServer`, prod via `AssetPublisher` (`composer demo:publish`) | No Node, no CDN. Costs ~430 KB in the package; licences (MIT) kept next to files. |
| Shell data | Layout receives `shell` + `current` from the page: `$v->layout('@admin/layout', [...])` | kaly-tpl layouts don't see page data; explicit and one line per page. Revisit if it becomes repetitive. |
| Account label | Displayed only if the principal is `Stringable` | Avoids an admin "user" contract. Open: keep or replace. |
| Authentication / guard | Application-owned (`Demo\Auth\ResolveUser`, `Demo\Auth\RequireAdmin`) on the admin module, following kaly docs/auth.md | Package ships no guard (identity and failure mode are app policy). Open: whether the package should **verify** at boot that the admin module carries a guard. |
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
- Acceptance results: R01 (nav duplicates only), R03 (custom page), F04 (login/logout), F05 (account label), R07 (GET on POST route → 405). Everything else not covered yet.

## Complexity audit

- Production PHP LOC (src/): 123 (3 classes: `Admin`, `Shell`, `NavItem`).
- Templates and integration CSS: 86 (2 templates) + 21 (`admin.css`); no JS.
- Direct runtime dependencies: kaly, kaly-di, kaly-contracts, kaly-tpl.
- Demo-only / test-only dependencies: kaly-tests, mago, nyholm/psr7, nyholm/psr7-server. Demo app: 482 lines; tests: 188 lines.
- Vendored assets: Actual CSS 0.22.0 (css + js), data-grid 3.11.0 (min js/css + Actual theme).
- New public contracts and why: `Admin` (Kaly has no vendor module discovery), `Shell`/`NavItem` (explicit menu with duplicate check).
- Abstractions removed or avoided: `Navigation` class merged into `Shell`; no guard/auth contract; no admin user interface; no template override layer; no asset abstraction (Kaly's own).
- Upstream issues (to file with maintainer approval):
  1. Kaly: a library cannot add an asset namespace without redefining the whole `AssetSources` list (`App.php:651-659`, `AssetSources` final). Reproducer: `$di->rebind(AssetSources::class, new AssetSources(['app' => …, 'admin' => …]))` in `configure()` silently drops module asset namespaces.
  2. kaly-tpl: no per-file template fallback; a package namespace can only be replaced whole (`TemplateLocator::addPath`).
  3. data-grid: `demo/demo-server.php` still answers `{meta:{total}, data}` while `parseResult` expects `{rows, total}`.
  4. Kaly docs: `docs/views.md` mentions `kaly-tpl:^0.4` and `@Module/template` (code uses the decamelized id).

## Remaining questions before 0.1

- Security gaps: no record-level authorization yet; guard presence is not enforced by the package.
- Integration gaps: template overrides; flash messages; data-grid initial render; kaly-forms Actual theme location.
- Breaking or unstable APIs: everything in `src/` is spike-level.
- Documentation gaps: adopter setup is only shown through the demo.
- Proposed next smallest change: see HANDOFF.md.
