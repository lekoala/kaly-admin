# Spike report

Status: **P0–P8 complete, including the pre-0.1 no-JavaScript simplification
and convention-first routing migration; candidate 0.1, not tagged or
published.** Last update: 2026-12-04.

## Summary

Kaly Admin is a small composition layer over Kaly, Actual CSS, data-grid and
kaly-forms. It provides a guarded shell, explicit navigation, a validated list
query/page contract, a standard list responder, one-shot flash messages and
optional assets. The application keeps identity, tenant scope, SQL, forms,
permissions and business operations.

- **Tests:** `composer test` green (51 tests / 384 assertions); browser harness green.
- **Catalog:** 54 documented, 51 implemented, 3 missing (`U02`, `U03`, `U04`),
  0 unknown/duplicate/uncatalogued.
- **Dependencies:** Kaly 0.18.0 plus the staged upstream `UrlView::for()`
  addition, kaly-tpl 0.7.0, kaly-forms 0.4.0, kaly-tests 0.8.0, data-grid
  3.12.0, Mago 1.63.2.
- **Not done:** tag/publication (maintainer approval), delete semantics, custom
  error pages. `Flash` waits for Kaly's generic feedback primitive.

## Current decisions

| Concern | Decision |
| --- | --- |
| Package shape | `Admin::mount()`, `AdminGuard`, `Shell`/`NavItem`, `Flash`, list query + standard list. No Resource/ORM/reflection/action executor. |
| Routing | Kaly convention routing for ordinary admin pages; `Post` suffixes for mutations; explicit routes remain an escape hatch. Navigation keys are stable section identities. No admin router/resolver/CRUD generator. |
| Runtime | Server-first; modern browsers with JavaScript enabled. No-JavaScript operation is a non-goal. |
| Lists | One `ListDefinition`/`ListResponder`/`@admin/list`; remote and local lists; optional `data-state`; data-grid is the only list interaction engine. |
| Forms | kaly-forms presentation with a `RequestInput` DTO allow-list; 422 on invalid input; never persist raw values. |
| Authorization | Guard is structural; every record/action handler re-checks permission and tenant scope. |
| Assets | No Node at runtime; prebuilt Actual CSS/data-grid/admin.css; dev server or `AssetPublisher`. |
| Extension | App routes/templates/services; override one package template with `ViewEngine::prependPath()`. |

Full boundaries: [architecture.md](docs/architecture.md),
[contracts.md](docs/contracts.md), [public-api.md](docs/public-api.md).

## P6 — catalog history

The project moved from `docs/acceptance.md` to `docs/test-catalog.md` with
identifier-only test names and an app comparator. kaly-tests 0.8.0 then shipped
native catalog parsing, titles and `--catalog-check`; the app comparator
(844 lines: CLI, support classes, tool tests) was removed after parity.
`composer catalog` is now native and `composer catalog:strict` exits 1 on the
three missing scenarios.

## P7 — standard list extraction

Four lists share one responder/template:

| Concern | Before | After |
| --- | ---: | ---: |
| App list controllers + templates | 966 | 512 |
| Shared package classes + templates | 0 | 512 |
| Total list code | 966 | 1024 (+58, 6.0 %) |

Per-resource app list code drops from 306/305/199/156 to 116/149/106/141 for
Customers/Products/Invoices/Tasks. The total grows 6 %; the gain is
one HTML/JSON/data-grid boundary and no per-resource list templates. Full
method: [p7-productivity.md](docs/p7-productivity.md).

After the pre-0.1 decision to require JavaScript, the fallback template and
redundant remote rows were removed. The same measurement is now 508 app lines,
240 package class lines and 162 package template lines: **910 total, down 114
(-11.1 %)** from P7. `ListQuery`/`ListPage` also lost 29 lines of link/toggle
helpers. Remote lists render columns, endpoint and optional `data-state`; local
lists keep their rows as data-grid's dataset; the shell has one `noscript`
notice.

## P8 — release evidence

- **Cold install:** `composer verify:cold` installs the workspace, publishes
  production assets and checks `/`, the anonymous `/admin` redirect and a
  published asset URL.
- **External consumer:** `examples/external-consumer` imports no demo classes,
  installs with `--no-dev`, mounts a stub identity and one AJAX-only remote
  list. Its HTML action does not load the source; `/admin/items/data` does.
- **Browser harness:** `tools/browser` is dev-only (Playwright, not installed by
  Composer). It covers initial state without a refetch, sort, filter, row
  actions, default row-click navigation, local tasks, narrow viewport, keyboard
focus and console errors. Run
  `tools/browser/run.sh`; set `CONSUMER_URL` to include the external consumer.
- **Template override:** U05 proves `prependPath('admin', $dir)` overrides
  `@admin/list` after boot without copying other templates.
- **Lowest dependencies:** `composer update --prefer-lowest --prefer-stable`
  then `composer test` is green on PHP 8.5.13. This required `nyholm/psr7`
  `^1.8.3` to avoid a PHP 8.5 implicit-nullable deprecation in 1.8.0.
- **Runtime simplification:** removed `_list-fallback`, the fallback-only
  `ListQuery`/`ListPage` helpers, remote `<tbody>` rows and the unused
  `data-total`/`data-page-size` hooks. Added one global `noscript` notice and
  replaced U01.plain with U01.script. No new feature.
- **Catalog evidence:** U05 added; 50/47/3. U02/U03 remain manual/browser-harness
  evidence rather than PHP definitions; U04 is the cold-install script. The
  catalog distinguishes implementation presence, not execution quality.
- **Mago:** no errors. Remaining warnings are `mixed` assignments at PDO/JSON/test
  boundaries; reviewed, not suppressed. `@` error suppression was removed from
  the new template test.

## Pre-0.1 convention routing migration

The Kaly application-development skill exposed a real deviation: `Admin::mount()`
unconditionally disabled Kaly's convention routing, and the demo duplicated
every action in `modules/Admin/config.php`. The package now configures only the
admin scope; routing stays the application's choice.

- `Admin::mount()` no longer calls `withoutConventionRouting()`; an application
  can still opt out with `$module->withoutConventionRouting()`.
- Demo controllers moved to `examples/demo/modules/Admin/src/Controller` under
  `Admin\Controller`; the external consumer moved to `Admin\Controller` too.
- Mutations use `createPost`, `editPost`, `archivePost`, `deactivatePost` and
  `retryPost`; GET confirmations keep the bare action name.
- `NavItem` gained a stable `key`; `ListDefinition::$nav` is that key, not a
  route name. Destinations accept a named route or a controller/action pair.
- `ListDefinition::$endpoint` accepts both forms; `ListResponder::view/local`
  take the request `HttpContext` to resolve the endpoint once.
- Kaly upstream gained `UrlView::for()` so templates can generate conventional
  URLs; `__invoke()` remains the named-route shorthand.

Measurements (`wc -l`, comments included): demo admin config 110 → 54, admin
controllers 1109 → 1099, package `src/` 991 → 1033; total 2210 → 2186 (-24,
-1.1 %). The external consumer config + controller went from 116 to 114 lines.
Adding a page is now a controller action plus a `NavItem`, not a route-table
entry. Tests cover conventional URLs, active navigation on list/detail/edit/
confirmation pages, alternate mount prefixes, GET/POST separation and the
external consumer.

## Pre-0.1 UX pass

The functional spike was complete but read as a skeleton: empty dashboard, no
icons, grey badges, raw ISO dates, a `details` menu on phones and a bare
sign-in. This pass makes the shell feel like a product without adding a
component library or a server abstraction.

| Concern | Decision |
| --- | --- |
| Behaviors | Reload Actual's own runtime (`actual.full.js`) for flyout, dialog/drawer, invoker commands and status bar; `admin.js` adds only theme, palette, flash toast, date localization and drawer close. |
| Icons | Tabler outline subset as one SVG sprite (43 icons, 7.8 KB, MIT) built by `tools/icons/build-sprite.php`; no icon font, no CDN. `NavItem::$icon` names a symbol. |
| Navigation | `NavItem::$group` (optional sidebar heading). Same partial in sidebar and drawer. |
| Command palette | No server endpoint: sidebar links (already permission-filtered) plus the current page header actions. Keyboard: Ctrl/⌘ K, arrows, Enter, Esc. |
| Theme | Follows the OS; the account menu can pin light/dark (`localStorage`, applied before paint by a nonce'd inline script). |
| Feedback | Success flash → status bar; warning/danger stay inline alerts. |
| Dates | One rule with data-grid: the reader's locale and zone. `ListColumn::$format` passes data-grid's own `date`/`datetime`/`number`/`boolean`; pages use `@admin/_time`. `_list-time` removed. |
| Status colours | A conventional vocabulary in `admin.css` keyed on `data-value`; applications add their words with one rule. |
| Pages | `@admin/_page-header` (back link, title, lede, actions) and `.admin-narrow` reading width. |
| Demo | Tenant-scoped dashboard read model (`Demo\Dashboard\Overview`: status counts, invoice totals, recent changes), profile-card sign-in. |

Evidence: `composer test` 51/384 green; catalog 54/51/3 (P06.dashboard,
P06.reader, P07, R10 added); browser harness extended (palette ranking and page
actions, Escape, theme persistence, status-bar flash, drawer) and green with the
external consumer. Mago: 0 errors; the 25 reviewed warnings are unchanged.

Not done: no record search in the palette (it would need an application
endpoint per resource and a contract; not justified yet), no per-user
preferences beyond the theme, no larger fixtures (tests pin current counts).

## Remaining questions before 0.1

- Maintainer review of the candidate public API and 0.1 approval.
- Release Kaly with `UrlView::for()`, then bump the package constraint and rerun
  `composer verify:cold`; until then the external consumer needs the patched
  local Kaly source.
- Whether U02/U03 should ever become PHP-executable definitions, or remain
  browser-harness/manual evidence.
- When Kaly accepts a generic feedback primitive, replace admin `Flash`.
- `--prefer-lowest` and browser CI jobs are in the workflow but cannot run here
  (no remote); local lowest and browser runs are green.
