# Kaly Admin

> A lean, server-first admin toolkit for Kaly applications.
> Assemble existing components. Keep business logic in the application.

Kaly Admin brings the productivity of SilverStripe ModelAdmin to Kaly without
an ORM, a CMS, an SPA, a frontend build or a second form system. It is an
optional composition package: Kaly owns routing and DI, Actual CSS owns the
look, data-grid owns lists, kaly-forms owns forms, and your application keeps
identity, permissions, tenant scope, SQL and business operations.

**Status:** 0.1.0 candidate, not tagged or published yet. See
[CHANGELOG.md](CHANGELOG.md).

![Dashboard: tenant-scoped key figures, what needs attention and recent changes](docs/screenshots/dashboard.png)

## What you get

- **A guarded shell.** One `Admin::mount()` call installs identity → CSRF →
  permission guard, a grouped sidebar with icons, a drawer on phones, an account
  menu with light/dark/system theme, and success messages in a status bar.
- **Keyboard first.** <kbd>Ctrl</kbd>/<kbd>⌘</kbd> <kbd>K</kbd> opens a command
  palette with every destination the user may see plus the current page's
  actions.
- **Standard lists.** Declare columns, filters and row actions; the package
  validates the data-grid query, serves HTML and JSON from the same scoped
  result, and renders status badges, localized dates and aligned amounts.
- **Consistent pages.** A shared page header (back link, title, lede, actions),
  icons, localized `<time>` and a reading width for records and forms. All CSS
  derives from Actual tokens, so a brand theme or dark mode needs no template
  change.
- **Forms without plumbing.** A form definition lists its fields and initial
  values; `AdminForms` adds the CSRF token, the refused values and translated
  errors, and an optional `AdminController` covers permission checks, feedback
  messages and 303 redirects.
- **Translated.** The shell, palette and lists ship in English and French and
  follow Kaly's request locale; the demo switches languages end to end.
- **No new framework.** No Resource class, no reflection-driven CRUD, no
  generated SQL, no admin router. Ordinary admin pages are Kaly controllers on
  convention routing.

| Command palette | Dark theme |
| --- | --- |
| ![Command palette over the products list](docs/screenshots/palette.png) | ![Customers list in dark mode](docs/screenshots/customers-dark.png) |

## Try the demo

Requirements: PHP ≥ 8.3 with `pdo_sqlite`, Composer and Make. No Node, no
database server.

```sh
composer install
make serve   # http://127.0.0.1:8080/ → pick a profile → /admin
```

The demo has customers, products, invoices from a fake external source, failed
tasks and a settings page across two tenants. Each sign-in profile shows a
different permission set. See [examples/demo](examples/demo/README.md).

## Use it in your application

```php
// modules/Admin/config.php: Kaly never loads modules from vendor/.
Admin::mount(
    $module,
    $di,
    shell: new Shell('My admin', [
        new NavItem('dashboard', 'Dashboard', [DashboardController::class, 'index'], icon: 'layout-dashboard'),
        new NavItem('customers', 'Customers', [CustomersController::class, 'index'], icon: 'users', group: 'Records'),
    ], logoutRoute: 'login:logout'),
    guard: new AdminGuard('admin.access', loginRoute: 'login:form'),
    identity: [ResolveUser::class],
);
```

The [guide](docs/guide.md) walks through installation, pages, lists, forms,
actions and permissions.

## Documentation

| Document | For |
| --- | --- |
| [Guide](docs/guide.md) | Adding the admin to a Kaly application |
| [Public API](docs/public-api.md) | The supported classes, templates, CSS hooks and assets |
| [Architecture](docs/architecture.md) | Ownership, contracts, security model and non-goals |
| [Dependencies](docs/dependencies.md) | Versions and the upstream facts the package relies on |
| [Test catalog](docs/test-catalog.md) | The behaviours the test suite guarantees |
| [Contributing](CONTRIBUTING.md) | Commands, conventions, traps and the release checklist |
| [AGENTS.md](AGENTS.md) | Non-negotiable rules for coding agents |

## Repository layout

```text
src/                         package code (Kaly\Admin\)
templates/                   package templates, registered as @kaly-admin
assets/                      prebuilt assets: Actual CSS + runtime, data-grid, icon sprite, admin.css/js
examples/demo/               the runnable demo application
examples/external-consumer/  minimal consumer used for release validation
tests/                       kaly-tests suites driving the demo over HTTP
tools/                       cold install, browser harness, icon sprite builder
docs/                        documentation
```

## License

MIT. Vendored assets keep their own licenses (Actual CSS, data-grid and
Tabler Icons are MIT; see `assets/vendor/*/`).
