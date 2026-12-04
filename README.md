# Kaly Admin — project starter

> A lean, server-first admin toolkit for Kaly applications.
> Assemble existing components. Keep business logic in the application.

**Status:** P0–P8 done; the pre-0.1 simplification made JavaScript-enabled browsers the supported environment, and admin pages now use Kaly's native convention routing. Candidate 0.1, not a released package. Implemented contracts are in [docs/contracts.md](docs/contracts.md) and the candidate surface is in [docs/public-api.md](docs/public-api.md). Date: 2026-12-04.

Kaly Admin aims to bring the productivity of SilverStripe ModelAdmin to Kaly without requiring an ORM, a CMS, an SPA, a frontend build or a second form system. It is an optional application-level composition package, not an expansion of Kaly core.

Server-first is the rule; JavaScript-free operation is not a goal. The server owns data, authorization and rendering, while data-grid owns enhanced list interaction. Consuming applications need no frontend build.

## What you get

![Dashboard: tenant-scoped key figures, what needs attention and recent changes](docs/screenshots/dashboard.png)

- **A real shell:** grouped sidebar with icons, a drawer on phones, an account
  menu, light/dark/system theme and success messages in Actual's status bar.
- **Keyboard first:** <kbd>Ctrl</kbd>/<kbd>⌘</kbd> <kbd>K</kbd> opens a command
  palette with every destination the principal may see plus the current page's
  actions.
- **Lists that read well:** data-grid with server-validated queries, status
  badges coloured by a conventional vocabulary, dates in the reader's locale and
  time zone, right-aligned amounts.
- **Consistent pages:** one page header (back link, title, lede, actions), a
  reading width for records and forms, tokens-only CSS so a brand theme or dark
  mode needs no template change.

| Command palette | Dark theme |
| --- | --- |
| ![Command palette over the products list](docs/screenshots/palette.png) | ![Customers list in dark mode](docs/screenshots/customers-dark.png) |

## Start here

1. Read [AGENTS.md](AGENTS.md): constraints and first assignment.
2. Read [ROADMAP.md](ROADMAP.md): small, ordered deliverables and stop/go gates.
3. Read [getting started](docs/getting-started.md) for the minimal existing-app recipe.
4. Read [adopting](docs/adopting.md) for the full setup, list, form and action patterns.
5. Read [architecture](docs/architecture.md), [contracts](docs/contracts.md) and [public API](docs/public-api.md): boundaries and candidate surface.
6. Use [integration inventory](docs/integrations.md) to verify dependency APIs; follow [reference application](docs/reference-app.md) and [test catalog](docs/test-catalog.md).
7. Record decisions and evidence in [SPIKE-REPORT.md](SPIKE-REPORT.md).

## Target experience

An application with existing authentication, repositories and forms adds a controller action, adds a navigation entry and gets a usable list with links to record pages and allowed actions. Ordinary admin URLs follow Kaly's controller/action convention, so a new page does not require a central route-table entry. A custom administration page is just a normal application page using the admin shell. Existing services remain usable outside admin.

The first successful implementation should be boring: small PHP contracts, native Kaly routing, templates, Actual CSS, data-grid and kaly-forms. No new framework within the framework.

## Quick start

Requirements: PHP ≥ 8.3 with Composer and `pdo_sqlite`. No Node, no external database.

```sh
composer install
composer serve          # http://127.0.0.1:8080/ → sign in, then /admin
composer test           # Mago format/lint/analyze/guard + kaly-tests
composer catalog        # scenario catalog completeness via native kaly-tests --catalog-check
composer catalog:strict # same report, but fail on missing scenarios
composer verify:cold    # cold install, production assets, external consumer
```

`composer verify:cold` currently requires a Kaly release containing
`UrlView::for()`; see [HANDOFF.md](HANDOFF.md). The demo seeds
`examples/demo/temp/demo.sqlite` on first boot (delete that file to reseed). Customers are tenant-scoped and support edit/archive; products support list/create/edit/deactivate; failed tasks support retry; settings has a form. Invoices use an in-memory external-style fake, so no credentials are needed. Sign in as `alice` (editor), `nina` (creator), `rita` (reader), `bob` (editor, tenant B) or `victor` (no admin access) from the login page.

## Layout

```text
src/            package code (Kaly\Admin\): Admin::mount(), AdminGuard, Shell, NavItem, Flash, List\* query + standard list responder
templates/      package templates, registered as @admin (kaly-tpl)
assets/         prebuilt files served as @admin (no Node): Actual CSS + runtime 0.22.0, data-grid 3.12.0, Tabler icon subset, admin.css/js
examples/demo/  the single runnable demo app: modules/Login, modules/Admin (Admin\Controller), SQLite + invoice fakes, Products
examples/external-consumer/  minimal consumer: no demo classes, --no-dev install
tools/          cold-install, dev-only browser harness, icon sprite builder
tests/          kaly-tests suites driving the demo through Kaly's TestClient
docs/           design notes, contracts, public API and verified integrations
```

An application enables the admin from its own `modules/Admin/config.php` (Kaly never loads modules from `vendor/`); see [examples/demo/modules/Admin/config.php](examples/demo/modules/Admin/config.php) and [examples/demo/bootstrap.php](examples/demo/bootstrap.php).

### Assets: development vs deployment

The package ships prebuilt CSS/JS; there is no Node step at any point.

- **Development** (`APP_DEBUG=true`): Kaly's `AssetServer` serves `/_assets/<namespace>/...` straight from the app and package directories. Nothing to publish.
- **Production** (`APP_DEBUG=false`): browser URLs are `/assets/<version>/<namespace>/...`, so the files must be copied once by the application's build step. The demo uses Kaly's publisher:

  ```sh
  composer demo:publish   # copies app + @admin sources to examples/demo/public/assets/<version>/
  ```

  `AssetPublisher` hashes the sources (or takes `APP_ASSETS_VERSION`), writes `public/assets/.version`, and refuses symlinks/executable files. Call it from your own build/CI script and serve `public/assets` with the web server; do not publish during a request. A published version is immutable: deploy a new version and let the plain `public/assets` cache headers do their job. `AssetPublisher::prune()` optionally removes old versions.

  The package only contributes the files it uses (Actual CSS and runtime, data-grid, the icon sprite, `admin.css`, `admin.js`); the app adds that namespace with `App::addAssetSource('admin', Admin::assetsDir())` instead of replacing the app/module namespaces.

### Test catalog

`docs/test-catalog.md` is the source of truth for the behaviours the demo
intends to verify. PHP tests reference a scenario by identifier only (`Q04`,
`U01.script`, `P05.list`); the catalog owns the canonical title and description.
`composer catalog` runs kaly-tests' native `--catalog-check` over a full,
unrestricted inventory and reports documented, implemented, missing, unknown,
duplicate and uncatalogued entries without acquiring resources.
`composer catalog:strict` adds `--require-complete` so a missing scenario fails.
This is traceability, not a measure of assertion quality.

## Status

P0–P8 are done, including the explicit pre-0.1 simplification that removed no-JavaScript list fallbacks and the convention-first routing migration. Candidate 0.1 is **not tagged or published**; maintainer approval and a Kaly release containing `UrlView::for()` are the remaining gates. See [SPIKE-REPORT.md](SPIKE-REPORT.md), [docs/p7-productivity.md](docs/p7-productivity.md), [docs/public-api.md](docs/public-api.md) and [HANDOFF.md](HANDOFF.md). API and directory names may still change; the constraints in [AGENTS.md](AGENTS.md) do not change without an explicit decision.
