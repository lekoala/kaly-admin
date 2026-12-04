# Kaly Admin — project starter

> A lean, server-first admin toolkit for Kaly applications.
> Assemble existing components. Keep business logic in the application.

**Status:** spike complete, candidate 0.1, not a released package. API sketches in the design bundle are non-normative; the implemented contracts are in [docs/contracts.md](docs/contracts.md). Date: 2026-12-04.

Kaly Admin aims to bring the productivity of SilverStripe ModelAdmin to Kaly without requiring an ORM, a CMS, an SPA, a frontend build or a second form system. It is an optional application-level composition package, not an expansion of Kaly core.

## Start here

1. Read [AGENTS.md](AGENTS.md): constraints and first assignment.
2. Read [ROADMAP.md](ROADMAP.md): small, ordered deliverables and stop/go gates.
3. Read [adopting](docs/adopting.md): the implemented setup, list, form and action patterns.
4. Read [architecture](docs/architecture.md) and [contracts](docs/contracts.md): boundaries and the implemented contracts.
5. Use [integration inventory](docs/integrations.md) to verify real dependency APIs before writing code.
6. Follow [reference application](docs/reference-app.md) and [test catalog](docs/test-catalog.md).
7. Record decisions and evidence in [SPIKE-REPORT.md](SPIKE-REPORT.md).

## Target experience

An application with existing authentication, repositories and forms registers a resource, adds it to the navigation and gets a usable list with links to record pages and allowed actions. A custom administration page is just a normal application page using the admin shell. Existing services remain usable outside admin.

The first successful implementation should be boring: small PHP contracts, existing routing, templates, Actual CSS, data-grid and kaly-forms. No new framework within the framework.

## Quick start

Requirements: PHP ≥ 8.3 with Composer and `pdo_sqlite`. No Node, no external database.

```sh
composer install
composer serve          # http://127.0.0.1:8080/admin → sign in with a demo fixture user
composer test           # Mago format/lint/analyze/guard + kaly-tests
composer catalog        # scenario catalog completeness via native kaly-tests --catalog-check
composer catalog:strict # same report, but fail on missing scenarios
```

The demo seeds `examples/demo/temp/demo.sqlite` on first boot (delete that file to reseed). Customers are tenant-scoped and support edit/archive; products support list/create/edit/deactivate; failed tasks support retry; settings has a form. Invoices use an in-memory external-style fake, so no credentials are needed. Sign in as `alice` (editor), `rita` (reader) or `bob` (editor, tenant B) from the login page.

## Layout

```text
src/            package code (Kaly\Admin\): Admin::mount(), AdminGuard, Shell, NavItem, Flash, List\* query + standard list responder
templates/      package templates, registered as @admin (kaly-tpl)
assets/         prebuilt files served as @admin (no Node): Actual CSS 0.22.0, data-grid 3.12.0, admin.css
examples/demo/  the single runnable demo app (Demo\): modules/Login, modules/Admin, SQLite + invoice fakes, Products
tests/          kaly-tests suites driving the demo through Kaly's TestClient
docs/           design notes and the verified integration inventory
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

  The package only contributes the files it uses (Actual CSS, data-grid, `admin.css`); the app adds that namespace with `App::addAssetSource('admin', Admin::assetsDir())` instead of replacing the app/module namespaces.

### Test catalog

`docs/test-catalog.md` is the source of truth for the behaviours the demo
intends to verify. PHP tests reference a scenario by identifier only (`Q04`,
`U01.plain`, `P05.list`); the catalog owns the canonical title and description.
`composer catalog` runs kaly-tests' native `--catalog-check` over a full,
unrestricted inventory and reports documented, implemented, missing, unknown,
duplicate and uncatalogued entries without acquiring resources.
`composer catalog:strict` adds `--require-complete` so a missing scenario fails.
This is traceability, not a measure of assertion quality.

## Status

Spike complete — P0–P5, P6a, P6b and P7 done; P8 release validation is in progress. Candidate 0.1 **not tagged or published**. See [SPIKE-REPORT.md](SPIKE-REPORT.md) for evidence, [docs/adopting.md](docs/adopting.md) for setup, [docs/p5-productivity.md](docs/p5-productivity.md) for the second-resource comparison, [docs/p7-productivity.md](docs/p7-productivity.md) for the standard-list tradeoff, and [HANDOFF.md](HANDOFF.md) for the remaining release steps. API and directory names may still change; the architectural constraints in [AGENTS.md](AGENTS.md) do not change without an explicit decision.
